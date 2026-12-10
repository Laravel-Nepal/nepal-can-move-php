<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;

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
