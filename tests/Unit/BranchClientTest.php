<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use LaravelNepal\NCM\Data\Branch;

it('builds branch DTOs from a mocked response', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode([
            [
                'pk' => 12,
                'code' => 'TINK1',
                'name' => 'TINKUNE',
                'geocode' => '27.68, 85.34',
                'address' => 'Tinkune, Kathmandu',
                'surcharge' => '0',
                'phone' => '015199684',
                'phone2' => null,
                'branch_type' => 'Main',
                'areas_covered' => 'Baneshwor, Sinamangal',
                'province_name' => 'Bagmati',
                'district_name' => 'Kathmandu',
            ],
        ], JSON_THROW_ON_ERROR)),
    ]);

    $branches = $ncm->getBranches();

    expect($branches)->toHaveCount(1)
        ->and($branches->first())->toBeInstanceOf(Branch::class)
        ->and($branches->first()?->name)->toBe('TINKUNE')
        ->and($branches->first()?->coordinates)->toBe(['latitude' => 27.68, 'longitude' => 85.34]);
});
