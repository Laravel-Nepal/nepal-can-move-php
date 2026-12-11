<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use LaravelNepal\NCM\Data\Staff;

it('returns the assigned pickup branches', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode(['KATHMANDU', 'POKHARA'], JSON_THROW_ON_ERROR)),
    ], $mock);

    expect($ncm->getAssignedBranches()->all())->toBe(['KATHMANDU', 'POKHARA'])
        ->and($mock->getLastRequest()?->getUri()->getPath())->toBe('/api/v2/vendor/assigned-branches');
});

it('returns an empty collection when no branches are assigned', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode([], JSON_THROW_ON_ERROR)),
    ]);

    expect($ncm->getAssignedBranches())->toBeEmpty();
});

it('returns a paginated staff list', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode([
            'count' => 45,
            'next' => 'https://demo.nepalcanmove.com/api/v2/vendor/staffs?page=2',
            'previous' => null,
            'results' => [
                ['id' => 12, 'name' => 'Ram Sharma', 'email' => 'ram@example.com', 'phone' => '9841234567'],
            ],
        ], JSON_THROW_ON_ERROR)),
    ], $mock);

    $staffs = $ncm->getStaffs('ram', page: 2, pageSize: 10);

    expect($staffs)->toHaveCount(1)
        ->and($staffs->first())->toBeInstanceOf(Staff::class)
        ->and($staffs->first()?->name)->toBe('Ram Sharma');

    parse_str($mock->getLastRequest()?->getUri()->getQuery() ?? '', $query);

    expect($query)->toEqual(['q' => 'ram', 'page' => '2', 'page_size' => '10']);
});

it('maps the pk field the api actually returns for staff', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode([
            'results' => [
                ['pk' => 8, 'name' => 'Deepak Staff', 'phone' => '9877777777', 'role' => 'Staff', 'email' => 'deepak@example.com', 'status' => false],
            ],
        ], JSON_THROW_ON_ERROR)),
    ]);

    $staff = $ncm->getStaffs()->first();

    expect($staff?->id)->toBe(8)
        ->and($staff?->role)->toBe('Staff')
        ->and($staff?->active)->toBeFalse();
});
