<?php

declare(strict_types=1);

namespace LaravelNepal\NCM\Managers;

use Illuminate\Support\Collection;
use LaravelNepal\NCM\Exceptions\NCMException;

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
}
