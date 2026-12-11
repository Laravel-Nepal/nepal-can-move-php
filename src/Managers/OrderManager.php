<?php

declare(strict_types=1);

namespace LaravelNepal\NCM\Managers;

use Illuminate\Support\Collection;
use LaravelNepal\NCM\Data\Comment;
use LaravelNepal\NCM\Data\CreateOrderRequest;
use LaravelNepal\NCM\Data\Order;
use LaravelNepal\NCM\Data\OrderStatus;
use LaravelNepal\NCM\Data\RedirectOrderRequest;
use LaravelNepal\NCM\Enums\OrderStatus as OrderStatusEnum;
use LaravelNepal\NCM\Exceptions\NCMException;

/**
 * @phpstan-import-type OrderData from Order
 * @phpstan-import-type OrderStatusData from OrderStatus
 * @phpstan-import-type CommentData from Comment
 */
trait OrderManager
{
    /**
     * Create a new order.
     *
     * @throws NCMException
     */
    public function createOrder(CreateOrderRequest $createOrderRequest): Order
    {
        /** @var OrderData $response */
        $response = $this->client->post('/v1/order/create', $createOrderRequest->toArray());

        if ($response === []) {
            throw new NCMException('Failed to create order: Invalid response from API.');
        }

        return new Order($response, $this);
    }

    /**
     * Get order details by order ID.
     *
     * @throws NCMException
     */
    public function getOrder(int $id): Order
    {
        /** @var OrderData $response */
        $response = $this->client->get('/v1/order', [
            'id' => $id,
        ]);

        return new Order($response, $this);
    }

    /**
     * Get order status history by order ID.
     *
     * @return Collection<int, OrderStatus>
     *
     * @throws NCMException
     */
    public function getOrderStatusHistory(int $id): Collection
    {
        /** @var array<OrderStatusData> $response */
        $response = $this->client->get('/v1/order/status', [
            'id' => $id,
        ]);

        if (empty($response)) {
            throw new NCMException("Order status not found for order ID: {$id}");
        }

        return collect($response)->map(fn ($status): OrderStatus => new OrderStatus($status, $this));
    }

    /**
     * Get latest order status by order ID.
     *
     * @throws NCMException
     */
    public function getOrderStatus(int $id): ?OrderStatus
    {
        $history = $this->getOrderStatusHistory($id);

        if ($history->isEmpty()) {
            return null;
        }

        return $history->sortByDesc(fn (OrderStatus $status): ?\Illuminate\Support\Carbon => $status->addedTime)->first();
    }

    /**
     * Get order status of multiple orders.
     *
     * @param  array<int>  $ids
     * @return Collection<int, OrderStatus>
     *
     * @throws NCMException
     */
    public function getOrdersStatuses(array $ids): Collection
    {
        /** @var array{'result': array<int, string>, 'errors': array<int>} $response */
        $response = $this->client->post('/v1/orders/statuses', [
            'orders' => $ids,
        ]);

        return collect($response['result'])
            ->map(fn (string $status, int $orderId): OrderStatus => new OrderStatus([
                'orderid' => $orderId,
                'status' => $status,
            ], $this))
            ->values();
    }

    /**
     * Add comment to an order.
     */
    public function addOrderComment(int $id, string $comment): bool
    {
        try {
            $this->client->post('/v1/comment', [
                'orderid' => $id,
                'comments' => $comment,
            ]);
        } catch (NCMException) {
            return false;
        }

        return true;
    }

    /**
     * Fetches comments of an order.
     *
     * @return Collection<int, Comment>
     *
     * @throws NCMException
     */
    public function getOrderComments(int $id): Collection
    {
        /** @var array<int|string, mixed> $response */
        $response = $this->client->get('/v1/order/comment', [
            'id' => $id,
        ]);

        if (isset($response['detail'])) {
            return collect();
        }

        /** @var array<int, CommentData> $rows */
        $rows = $response;

        return collect($rows)->map(fn (array $comment): Comment => new Comment($comment, $this));
    }

    /**
     * Fetches comments done by NCM for multiple orders.
     * This will return last 25 comments.
     *
     * @return Collection<int, Comment>
     *
     * @throws NCMException
     */
    public function getOrdersComments(): Collection
    {
        /** @var array<CommentData> $response */
        $response = $this->client->get('/v1/order/getbulkcomments');

        if (isset($response['detail'])) {
            return collect();
        }

        return collect($response)
            ->values()
            ->map(fn (array $comment): Comment => new Comment($comment, $this));
    }

    /**
     * Mark an order for return process.
     *
     * @param  string|null  $reason  Reason for returning the order
     *
     * @throws NCMException
     */
    public function returnOrder(int $id, ?string $reason = null): bool
    {
        $order = $this->getOrderStatus($id);

        if ($order === null) {
            throw new NCMException("Order with ID {$id} not found.");
        }

        if (! in_array($order->status, [OrderStatusEnum::Arrived, OrderStatusEnum::PickupComplete, OrderStatusEnum::ReturnedToWarehouse])) {
            throw new NCMException("Order with ID {$id} of status {$order->status->getLabel()} cannot be marked for return.");
        }

        $this->client->post('/v2/vendor/order/return', [
            'pk' => $id,
            'comment' => $reason,
        ]);

        return true;
    }

    /**
     * Mark an order for exchange process.
     *
     * @throws NCMException
     */
    public function exchangeOrder(int $id): true
    {
        $order = $this->getOrderStatus($id);

        if ($order === null) {
            throw new NCMException("Order with ID {$id} not found.");
        }

        if ($order->status !== OrderStatusEnum::Delivered) {
            throw new NCMException("Order with ID {$id} of status {$order->status->getLabel()} cannot be marked for exchange.");
        }

        $this->client->post('/v2/vendor/order/exchange-create', [
            'pk' => $id,
        ]);

        return true;
    }

    /**
     * Mark an order for redirect to another customer.
     *
     * @throws NCMException
     */
    public function redirectOrder(RedirectOrderRequest $redirectOrderRequest): bool
    {
        $orderId = $redirectOrderRequest->orderId;

        $order = $this->getOrderStatus($orderId);

        if ($order === null) {
            throw new NCMException("Order with ID {$orderId} not found.");
        }

        if (! in_array($order->status, [OrderStatusEnum::Arrived, OrderStatusEnum::PickupComplete, OrderStatusEnum::ReturnedToWarehouse])) {
            throw new NCMException("Order with ID {$orderId} of status {$order->status->getLabel()} cannot be marked for return.");
        }

        $this->client->post('/v2/vendor/order/redirect', $redirectOrderRequest->toArray());

        return true;
    }

    /**
     * Fetch the label data of a single order.
     *
     * @return array<string, mixed>
     *
     * @throws NCMException
     */
    public function getOrderLabel(int $orderId): array
    {
        /** @var array<string, mixed> $response */
        $response = $this->client->get('/v2/vendor/order/label/'.$orderId);

        return $response;
    }

    /**
     * Fetch label data for multiple orders.
     *
     * Labels are not guaranteed to be in request order; match by orderid.
     * IDs belonging to another vendor are returned in not_found.
     *
     * @param  array<int>  $ids
     * @return array{labels: array<int, array<string, mixed>>, not_found: array<int>}
     *
     * @throws NCMException
     */
    public function getOrderLabels(array $ids): array
    {
        /** @var array{labels: array<int, array<string, mixed>>, not_found: array<int>} $response */
        $response = $this->client->post('/v2/vendor/order/label/', [
            'ids' => $ids,
        ]);

        return $response;
    }
}
