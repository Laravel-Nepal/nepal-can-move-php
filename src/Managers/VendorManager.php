<?php

declare(strict_types=1);

namespace LaravelNepal\NCM\Managers;

use Illuminate\Support\Collection;
use LaravelNepal\NCM\Data\Customer;
use LaravelNepal\NCM\Data\Staff;
use LaravelNepal\NCM\Exceptions\NCMException;

/** @phpstan-import-type CustomerData from Customer
 * @phpstan-import-type StaffData from Staff
 */
trait VendorManager
{
    /**
     * Fetch the pickup branches assigned to the authenticated vendor.
     *
     * @return Collection<int, string>
     *
     * @throws NCMException
     */
    public function getAssignedBranches(): Collection
    {
        /** @var array<int, string> $response */
        $response = $this->client->get('/v2/vendor/assigned-branches');

        return collect($response)->values();
    }

    /**
     * Fetch the vendor staff directory.
     *
     * @return Collection<int, Staff>
     *
     * @throws NCMException
     */
    public function getStaffs(?string $query = null, int $page = 1, int $pageSize = 20): Collection
    {
        $params = [
            'page' => $page,
            'page_size' => $pageSize,
        ];

        if ($query !== null && trim($query) !== '') {
            $params['q'] = $query;
        }

        /** @var array{'results'?: array<StaffData>} $response */
        $response = $this->client->get('/v2/vendor/staffs', $params);

        return collect($response['results'] ?? [])
            ->map(fn (array $staff): Staff => new Staff($staff, $this))
            ->values();
    }

    /**
     * Fetch the customers belonging to the vendor.
     *
     * @return Collection<int, Customer>
     *
     * @throws NCMException
     */
    public function getCustomers(?string $name = null, ?string $phone = null, int $page = 1, int $pageSize = 25): Collection
    {
        $params = [
            'page' => $page,
            'page_size' => $pageSize,
        ];

        if ($name !== null && trim($name) !== '') {
            $params['name'] = $name;
        }

        if ($phone !== null && trim($phone) !== '') {
            $params['phone'] = $phone;
        }

        /** @var array{'results'?: array<CustomerData>} $response */
        $response = $this->client->get('/v2/vendor/customers', $params);

        return collect($response['results'] ?? [])
            ->map(fn (array $customer): Customer => new Customer($customer, $this))
            ->values();
    }

    /**
     * Fetch a customer profile with its order history.
     *
     * @throws NCMException
     */
    public function getCustomerDetail(int $customerId): Customer
    {
        /** @var CustomerData $response */
        $response = $this->client->get('/v2/vendor/customers/'.$customerId.'/detail');

        return new Customer($response, $this);
    }

    /**
     * Fetch delivery performance stats for a customer phone number.
     *
     * @return array{phone: string, total_orders: int, total_delivered: int, total_returned: int, last_update: string|null}
     *
     * @throws NCMException
     */
    public function getCustomerRatings(string $phone): array
    {
        /** @var array{phone: string, total_orders: int, total_delivered: int, total_returned: int, last_update: string|null} $response */
        $response = $this->client->get('/v2/vendor/ratings', [
            'phone' => $phone,
        ]);

        return $response;
    }
}
