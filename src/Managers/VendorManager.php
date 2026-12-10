<?php

declare(strict_types=1);

namespace LaravelNepal\NCM\Managers;

use Illuminate\Support\Collection;
use LaravelNepal\NCM\Data\Staff;
use LaravelNepal\NCM\Exceptions\NCMException;

/** @phpstan-import-type StaffData from Staff */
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
}
