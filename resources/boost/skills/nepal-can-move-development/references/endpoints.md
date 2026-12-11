# Endpoint Map

All helpers are reachable through `LaravelNepal\NCM\Facades\NCM` or `app(NCM::class)`. Every call throws `NCMException` on a non 2xx response, with three exceptions: `addOrderComment()` returns `false` instead of throwing, `getOrdersComments()` returns an empty collection when the API answers with a `detail` field, and `testWebhookUrl()` returns `false` when your own endpoint is unreachable or answers non 2xx. Payloads are documented against the NCM API documentation dated 2026-05-27.

## Branches and rates

| Helper | Endpoint | Returns |
| --- | --- | --- |
| `getBranches()` | `GET /v2/branches` | `Collection<int, Branch>` |
| `getDeliveryCharge($source, $destination, $deliveryType)` | `GET /v1/shipping-rate` | `float` |
| `getAssignedBranches()` | `GET /v2/vendor/assigned-branches` | `Collection<int, string>` |

`getDeliveryCharge()` sends branch **names** and maps the enum to `Pickup/Collect`, `Send`, `D2B`, `B2B`.

## Orders

| Helper | Endpoint | Returns |
| --- | --- | --- |
| `createOrder(CreateOrderRequest)` | `POST /v1/order/create` | `Order` |
| `getOrder(int $id)` | `GET /v1/order?id=` | `Order` |
| `getOrderStatusHistory(int $id)` | `GET /v1/order/status?id=` | `Collection<int, OrderStatus>` |
| `getOrderStatus(int $id)` | same as above | `?OrderStatus` |
| `getOrdersStatuses(array $ids)` | `POST /v1/orders/statuses` | `Collection<int, OrderStatus>` |
| `getOrderComments(int $id)` | `GET /v1/order/comment?id=` | `Collection<int, Comment>` |
| `getOrdersComments()` | `GET /v1/order/getbulkcomments` | `Collection<int, Comment>`, last 25 |
| `addOrderComment(int $id, string $comment)` | `POST /v1/comment` | `bool` |
| `returnOrder(int $id, ?string $reason)` | `POST /v2/vendor/order/return` | `bool` |
| `exchangeOrder(int $id)` | `POST /v2/vendor/order/exchange-create` | `true` |
| `redirectOrder(RedirectOrderRequest)` | `POST /v2/vendor/order/redirect` | `bool` |
| `getOrderLabel(int $id)` | `GET /v2/vendor/order/label/{id}` | `array<string, mixed>` |
| `getOrderLabels(array $ids)` | `POST /v2/vendor/order/label/` | `array{labels: array, not_found: array}` |

Local guards before mutating:

- `returnOrder()` allows only `Arrived`, `PickupComplete`, `ReturnedToWarehouse`. `exchangeOrder()` allows only `Delivered`. `redirectOrder()` reuses the return guard.
- Those guards call `getOrderStatus()` first, so a mutation costs one extra API view.

Bulk status response:

```json
{ "result": { "4041": "Pickup Order Created" }, "errors": [4042] }
```

`errors` IDs are dropped by the SDK. `result` keys are strings on the wire.

## Vendor directory

| Helper | Endpoint | Returns |
| --- | --- | --- |
| `getStaffs(?string $query, int $page, int $pageSize)` | `GET /v2/vendor/staffs` | `Collection<int, Staff>` |
| `getCustomers(?string $name, ?string $phone, int $page, int $pageSize)` | `GET /v2/vendor/customers` | `Collection<int, Customer>` |
| `getCustomerDetail(int $id)` | `GET /v2/vendor/customers/{id}/detail` | `Customer` with `orders` |
| `getCustomerRatings(string $phone)` | `GET /v2/vendor/ratings?phone=` | `array{phone, total_orders, total_delivered, total_returned, last_update}` |

Live responses use `pk` for staff IDs (not the `id` the documentation shows), and staff rows also carry `role` and `status`; the DTO maps `id`, `role` and `active`. Customers and staff both accept `page` / `page_size` and return only `results`.

## Tickets

| Helper | Endpoint | Returns |
| --- | --- | --- |
| `createSupportTicket(TicketType, string $message, ?string $branch)` | `POST /v2/vendor/ticket/create/new` | `bool` |
| `createCODTransferTicket($bankName, $accountHolderName, $accountNumber)` | `POST /v2/vendor/ticket/cod/create` | `int` ticket ID |
| `closeTicket(int $id)` | `POST /v2/vendor/ticket/close/{id}` | `bool` |
| `getTicketDetail(int $id)` | `GET /v1/tickets/{id}/detail` | `array<string, mixed>` |
| `respondToTicket(int $id, string $message)` | `POST /v1/vendor/tickets/{id}/response` | `array<string, mixed>` |

`branch` is required for `TicketType::Pickup` and must be one of `getAssignedBranches()`. `respondToTicket()` is vendor visible and reopens a closed ticket.

Both ticket creation paths answer on demo and return different bodies: `/v2/vendor/ticket/create/new` returns `201 {"message":"Ticket created","ticket":1333}`, the legacy `/v2/vendor/ticket/create` returns `200 {"message":"Ticket successfully created","ticketid":1334}`. The SDK posts to `/new`; only the boolean result is exposed.

## Webhooks

| Helper | Endpoint | Returns |
| --- | --- | --- |
| `setWebhookUrl(string $url)` | `POST /v2/vendor/webhook` | `bool` |
| `removeWebhookUrl()` | same, empty string | `bool` |
| `testWebhookUrl(string $url)` | `POST /v2/vendor/webhook/test` | `bool`, true only on a 2xx answer from your endpoint |
| `parseWebhook(array $payload)` | none, local | `StatusEvent` |

Incoming payload carries `event`, `status`, `timestamp` and either `order_id` or `order_ids`. Unknown events and payloads without an order ID throw `NCMException`.
