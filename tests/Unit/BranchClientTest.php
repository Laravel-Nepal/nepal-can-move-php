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

it('parses DMS geocodes and safely handles missing or invalid values', function () {
    $makeBranch = fn (int $pk, ?string $geocode): array => [
        'pk' => $pk,
        'code' => "B{$pk}",
        'name' => "Branch {$pk}",
        'geocode' => $geocode,
        'address' => 'Kathmandu',
        'surcharge' => '0',
        'phone' => '015199684',
        'phone2' => null,
        'branch_type' => 'Branch',
        'areas_covered' => null,
        'province_name' => 'Bagmati',
        'district_name' => 'Kathmandu',
    ];

    $ncm = ncmMock([
        new Response(200, [], json_encode([
            $makeBranch(567, "28°47'36.5\"N 82°17'58.8\"E"),
            $makeBranch(598, "28°47'16.0\"N 82°21'07.2\"E"),
            $makeBranch(599, null),
            $makeBranch(600, 'not a geocode'),
            $makeBranch(601, '   '),
            $makeBranch(602, "28°47'36.5\"S 82°17'58.8\"W"),
        ], JSON_THROW_ON_ERROR)),
    ]);

    set_error_handler(fn (int $severity, string $message, string $file, int $line): never => throw new ErrorException($message, 0, $severity, $file, $line));

    try {
        $branches = $ncm->getBranches()->values();
    } finally {
        restore_error_handler();
    }

    expect(round($branches[0]->coordinates['latitude'], 6))->toBe(28.793472)
        ->and(round($branches[0]->coordinates['longitude'], 6))->toBe(82.299667)
        ->and(round($branches[1]->coordinates['latitude'], 6))->toBe(28.787778)
        ->and(round($branches[1]->coordinates['longitude'], 6))->toBe(82.352)
        ->and($branches[2]->coordinates)->toBe(['latitude' => 0.0, 'longitude' => 0.0])
        ->and($branches[3]->coordinates)->toBe(['latitude' => 0.0, 'longitude' => 0.0])
        ->and($branches[4]->coordinates)->toBe(['latitude' => 0.0, 'longitude' => 0.0])
        ->and(round($branches[5]->coordinates['latitude'], 6))->toBe(-28.793472)
        ->and(round($branches[5]->coordinates['longitude'], 6))->toBe(-82.299667);
});
