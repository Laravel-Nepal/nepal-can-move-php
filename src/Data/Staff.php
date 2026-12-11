<?php

declare(strict_types=1);

namespace LaravelNepal\NCM\Data;

/**
 * @phpstan-type StaffData array{
 *     pk?: int,
 *     id?: int,
 *     name: string,
 *     email?: string|null,
 *     phone?: string|null,
 *     role?: string|null,
 *     status?: bool|null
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

    /**
     * The role label of the staff member, as reported by the API.
     */
    public ?string $role = null;

    /**
     * Whether the staff member is active, as reported by the API.
     */
    public ?bool $active = null;

    protected function fromResponse(array $response): void
    {
        $this->id = (int) ($response['pk'] ?? $response['id'] ?? 0);
        $this->name = $response['name'];
        $this->email = $response['email'] ?? null;
        $this->phone = $response['phone'] ?? null;
        $this->role = $response['role'] ?? null;
        $this->active = $response['status'] ?? null;
    }
}
