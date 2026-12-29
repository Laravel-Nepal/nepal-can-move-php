<?php

declare(strict_types=1);

namespace LaravelNepal\NCM\Data;

/**
 * @phpstan-type BranchData array{
 *      pk: int,
 *      code: string,
 *      name: string,
 *      geocode: string|null,
 *      address: string,
 *      surcharge: string,
 *      phone: string,
 *      branch_type: string,
 *      areas_covered: string|null,
 *      phone2: string|null,
 *      province_name: string,
 *      district_name: string
 * }
 *
 * @template-extends BaseData<BranchData>
 */
final class Branch extends BaseData
{
    /**
     * The unique ID of the branch.
     */
    public int $id;

    /**
     * The code of the branch.
     */
    public string $code;

    /**
     * The name of the branch.
     */
    public string $name;

    /**
     * The geocode of the branch.
     *
     * @var array<'latitude'|'longitude', float>
     */
    public array $coordinates;

    /**
     * The address of the branch.
     */
    public ?string $address = null;

    /**
     * The surcharge of the branch.
     */
    public float $surcharge;

    /**
     * The primary phone number of the branch.
     */
    public string $phone;

    /**
     * The secondary phone number of the branch.
     */
    public ?string $phone2 = null;

    /**
     * The type of the branch.
     */
    public string $branchType;

    /**
     * The areas covered by the branch.
     *
     * @var array<int, string>
     */
    public array $areasCovered;

    /**
     * The province name where the branch is located.
     */
    public string $provinceName;

    /**
     * The district name where the branch is located.
     */
    public string $districtName;

    protected function fromResponse(array $response): void
    {
        $this->id = $response['pk'];
        $this->code = $response['code'];
        $this->name = $response['name'];
        $this->coordinates = $this->parseCoordinates($response['geocode']);
        $this->address = $response['address'];
        $this->surcharge = (float) $response['surcharge'];
        $this->phone = $response['phone'];
        $this->phone2 = $response['phone2'] ?? null;
        $this->branchType = $response['branch_type'];
        $this->areasCovered = isset($response['areas_covered']) ? array_map(trim(...), explode(',', $response['areas_covered'])) : [];
        $this->provinceName = $response['province_name'];
        $this->districtName = $response['district_name'];
    }

    /**
     * @return array{latitude: float, longitude: float}
     */
    private function parseCoordinates(?string $geocode): array
    {
        $geocode = preg_replace('/^\s+|\s+$/u', '', $geocode ?? '') ?? '';

        if ($geocode === '') {
            return ['latitude' => 0.0, 'longitude' => 0.0];
        }

        if (str_contains($geocode, ',')) {
            [$latitude, $longitude] = array_map(trim(...), explode(',', $geocode, 2));

            return [
                'latitude' => (float) $latitude,
                'longitude' => (float) $longitude,
            ];
        }

        if (preg_match('/^(\d+(?:\.\d+)?)°\s*(\d+(?:\.\d+)?)\'\s*(\d+(?:\.\d+)?)"\s*([NS])\s+(\d+(?:\.\d+)?)°\s*(\d+(?:\.\d+)?)\'\s*(\d+(?:\.\d+)?)"\s*([EW])$/i', $geocode, $matches) === 1) {
            $latitude = (float) $matches[1] + (float) $matches[2] / 60 + (float) $matches[3] / 3600;
            $longitude = (float) $matches[5] + (float) $matches[6] / 60 + (float) $matches[7] / 3600;

            return [
                'latitude' => in_array($matches[4], ['S', 's'], true) ? -$latitude : $latitude,
                'longitude' => in_array($matches[8], ['W', 'w'], true) ? -$longitude : $longitude,
            ];
        }

        return ['latitude' => 0.0, 'longitude' => 0.0];
    }
}
