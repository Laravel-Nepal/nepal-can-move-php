# Data Objects and Enums

DTOs extend `LaravelNepal\NCM\Data\BaseData` and are built from the raw API array plus the client, so a DTO can perform follow-up calls.

## Data objects

| Class | Properties |
| --- | --- |
| `Branch` | `id`, `code`, `name`, `coordinates` (`latitude`, `longitude`), `address`, `surcharge`, `phone`, `phone2`, `branchType`, `areasCovered`, `provinceName`, `districtName` |
| `Order` | `id`, `weight`, `deliveryCharge`, `deliveryType`, `codCharge`, `active`, `deliveryDate`; methods `statusHistory()`, `status()`, `comments()`, `addComment()`, `return()`, `exchange()`, `redirect()` |
| `OrderStatus` | `orderId`, `status` (`OrderStatus` enum), `addedTime`, `vendorReturn` |
| `Comment` | `id` (from `pk`), `orderid`, `comments`, `addedBy`, `addedTime` |
| `Customer` | `id`, `name`, `phone`, `address`, `email`, `orders` (raw array, detail response only) |
| `Staff` | `id` (from `pk`), `name`, `email`, `phone`, `role`, `active` |
| `StatusEvent` | `orderIds`, `event` (`EventStatus`), `timestamp`, `status`; methods `getOrderStatus()`, `isBulk()` |

Request DTOs:

- `CreateOrderRequest(name, phone, codCharge, address, sourceBranch, destinationBranch, phone2, package, orderIdentifier, instruction, deliveryType, weight)`
- `RedirectOrderRequest(orderId, name, phone, address, orderIdentifier, destinationBranchId, codCharge)`

Both expose `toArray()`; do not hand-build the payload.

## Enums

`DeliveryType`: `DoorToDoor`, `BranchToDoor`, `DoorToBranch`, `BranchToBranch`.

`OrderStatus`: `Drop off Order Created`, `Order Created`, `Pickup Order Created`, `Sent for Pickup`, `Drop off Order Collected`, `Pickup Complete`, `Dispatched`, `Arrived`, `Returned to Warehouse`, `Sent for Delivery`, `Delivered`, `Cancelled`, `Sent to Vendor`.

`EventStatus` and its mapped order status:

| Webhook event | `getOrderStatus()` |
| --- | --- |
| `pickup_completed` | `PickupComplete` |
| `sent_for_delivery` | `SentForDelivery` |
| `order_dispatched` | `Dispatched` |
| `order_arrived` | `Arrived` |
| `delivery_completed` | `Delivered` |

`TicketType`: `General`, `Order Processing`, `Return`, `Pickup`.

## Testing

The package ships an offline harness. Tests inject a mocked Guzzle handler through the `NCM` constructor:

```php
$ncm = ncmMock([
    new Response(200, [], json_encode(['KATHMANDU', 'POKHARA'], JSON_THROW_ON_ERROR)),
]);

expect($ncm->getAssignedBranches()->all())->toBe(['KATHMANDU', 'POKHARA']);
```

`ncmMock($responses, ?MockHandler &$mock)` lives in `tests/Pest.php`; pass `$mock` by reference to assert the request path, query or JSON body. Never point tests at the live API; it creates real orders.
