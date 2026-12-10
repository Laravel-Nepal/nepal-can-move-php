<?php

declare(strict_types=1);

namespace LaravelNepal\NCM\Data;

/**
 * @phpstan-type StaffData array{
 *     id: int,
 *     name: string,
 *     email?: string|null,
 *     phone?: string|null
 * }
 *
 * @template-extends BaseData<StaffData>
 */
final class Staff extends BaseData
{
    /**
     * The unique ID of the staff member.
     */
    public int $id;

    /**
     * The name of the staff member.
     */
    public string $name;

    /**
     * The email of the staff member.
     */
    public ?string $email = null;

    /**
     * The phone number of the staff member.
     */
    public ?string $phone = null;

    protected function fromResponse(array $response): void
    {
        $this->id = $response['id'];
        $this->name = $response['name'];
        $this->email = $response['email'] ?? null;
        $this->phone = $response['phone'] ?? null;
    }
}
