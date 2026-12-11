---
name: nepal-can-move-development
description: Integrate, extend, and debug the Nepal Can Move PHP SDK in a Laravel app, covering order creation, tracking, comments, returns, redirects, labels, tickets, vendor lookups, and webhook handling.
license: MIT
tags:
  - laravel
  - php
  - nepal-can-move
  - logistics
  - shipping
  - sdk
metadata:
  author: Achyut Neupane
---

# Nepal Can Move Development

## Context

You are working in a Laravel application (10.x, 11.x or 12.x, PHP 8.2+) that integrates the Nepal Can Move (NCM) courier API through `laravel-nepal/nepal-can-move`. The package wraps the HTTP API, normalizes responses into typed DTOs, and exposes enums for delivery types, order statuses, webhook events and ticket types.

## Rules

- Configure via env only: `NCM_TOKEN`, `NCM_SANDBOX_MODE`, plus optional `NCM_LIVE_BASE_URL` / `NCM_DEMO_BASE_URL` (`config/nepal-can-move.php`). Sandbox hits `https://demo.nepalcanmove.com/api/`.
- Never hardcode a token. It is resolved by `NCMServiceProvider` and the container throws `NCMException` when missing.
- Call through the facade or container, not by constructing clients: `NCM::createOrder(...)` or `app(NCM::class)`. Manager methods come from traits in `src/Managers/` merged by `HasManagers`.
- Every API failure throws `LaravelNepal\NCM\Exceptions\NCMException`. Catch it once at the boundaries where the user sees the message; do not swallow it.
- Pass DTOs, not arrays: `CreateOrderRequest` for new orders, `RedirectOrderRequest` for redirects. Both have `toArray()` for the wire payload, so build the DTO and let it serialize.
- Delivery types are normalized in `src/Enums/DeliveryType.php`. Order creation uses `Door2Door`, `Branch2Door`, `Door2Branch`, `Branch2Branch`; the shipping-rate endpoint uses `Pickup/Collect`, `Send`, `D2B`, `B2B`. Always use the enum, never the raw strings.
- Order status values are enum cases in `src/Enums/OrderStatus.php`. Compare with `===` against the enum, not against strings.
- Respect API limits: 1,000 order creations and 20,000 order views per day. Never poll status in a tight loop or per row of a table.
- `getOrdersStatuses()` accepts a batch of IDs and silently drops IDs the API reports in `errors`. Do not assume the result is index-aligned with the input; key it by `orderId`.
- `Comment::$id` comes from the `pk` field, which both comment endpoints return. Do not assume the ordering of `getOrdersComments()`; it is the API's latest-first list.
- `Order::$codCharge` and `Order::$weight` are nullable and `$active` may be null; the detail endpoint does not always return them.
- Paginated vendor lists (`getStaffs`, `getCustomers`) take `page` / `pageSize` and return only the results collection. Pagination counters are not exposed, so advance pages explicitly and stop when a page comes back empty.
- `Pickup` support tickets require the handling `branch`, and it must be one of `getAssignedBranches()`. Other ticket types must omit it.
- Labels: `getOrderLabels()` returns `['labels' => [...], 'not_found' => [...]]`. Labels are not guaranteed to be in request order, so match on `orderid`, and keep batches at or below 100 IDs.
- Webhooks: verify the request is genuine yourself, since NCM sends no signature. Then `NCM::parseWebhook($request->all())` returns a `StatusEvent`; it throws `NCMException` for an unknown event or a missing order ID.
- `testWebhookUrl()` returns `true` only when NCM reached your endpoint and it answered 2xx.
- Queue anything that creates or mutates orders. These calls are slow and rate limited, and a retry on a timeout can duplicate an order.

## Usage

```php
use LaravelNepal\NCM\Facades\NCM;
use LaravelNepal\NCM\Data\CreateOrderRequest;
use LaravelNepal\NCM\Enums\DeliveryType;

$order = NCM::createOrder(new CreateOrderRequest(
    name: 'Achyut Neupane',
    phone: '9800000000',
    codCharge: '1500',
    address: 'Lakeside, Pokhara',
    sourceBranch: 'KATHMANDU',
    destinationBranch: 'POKHARA',
    package: 'Books',
    deliveryType: DeliveryType::DoorToDoor,
));

echo $order->id;
echo $order->status()?->status->getLabel();
```

```php
// Delivery charge before creating the order
$charge = NCM::getDeliveryCharge($source, $destination, DeliveryType::BranchToBranch);

// Latest status of many orders, keyed by order id
$statuses = NCM::getOrdersStatuses($ids)->keyBy('orderId');

// Return and redirect
$order->return('Customer refused the delivery');
$order->redirect(new RedirectOrderRequest(
    orderId: $order->id,
    name: 'Receiver',
    phone: '9811111111',
    address: 'New Address, Kathmandu',
    orderIdentifier: 'ORD-REF-2',
    destinationBranchId: 5,
    codCharge: 1600.0,
));
```

```php
// Webhook controller
$event = NCM::parseWebhook($request->all());

foreach ($event->orderIds as $orderId) {
    // dispatch a job; do not call the NCM API inline
}
```

## Anti-patterns / Gotchas

- Assuming `getOrder()` returns comments or status history. They are separate calls exposed as `comments()` and `statusHistory()`.
- Reading `Comment::$id` without a null check.
- Using raw delivery strings (`D2B`, `Send`) in order creation; those belong to the shipping-rate endpoint only.
- Treating `getOrdersStatuses()` as a full result set. Missing IDs appear in `errors` and never throw.
- Creating `Pickup` tickets without a branch, or with a branch not assigned to the vendor.
- Calling order mutations inside a loop over a large table and tripping the daily limit.
- Assuming `active`, `cod_charge` or `weight` is always present on an `Order`.
- Trusting webhook payloads without a shared secret in the URL.
- Dropping `NCMException` silently in queued jobs, which hides invalid addresses and branch names.

## References

- `references/endpoints.md` for the full helper, path and payload map.
- `references/data-objects.md` for DTO properties, enums and event mapping.
- GitHub Repository: https://github.com/Laravel-Nepal/nepal-can-move-php
- Laravel Boost: https://laravel.com/docs/boost
