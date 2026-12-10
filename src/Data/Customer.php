<?php

declare(strict_types=1);

namespace LaravelNepal\NCM\Data;

/**
 * @phpstan-type CustomerData array{
 *     id: int,
 *     name: string,
 *     phone: string,
 *     address?: string|null,
 *     email?: string|null,
 *     orders?: array<int, array<string, mixed>>
 * }
 *
 * @template-extends BaseData<CustomerData>
 */
final class Customer extends BaseData
{
    /**
     * The unique ID of the customer.
     */
    public int $id;

    /**
     * The name of the customer.
     */
    public string $name;

    /**
     * The phone number of the customer.
     */
    public string $phone;

    /**
     * The address of the customer.
     */
    public ?string $address = null;

    /**
     * The email of the customer.
     */
    public ?string $email = null;

    /**
     * The raw order history of the customer, only present on the detail response.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $orders = [];

    protected function fromResponse(array $response): void
    {
        $this->id = $response['id'];
        $this->name = $response['name'];
        $this->phone = $response['phone'];
        $this->address = $response['address'] ?? null;
        $this->email = $response['email'] ?? null;
        $this->orders = $response['orders'] ?? [];
    }
}
