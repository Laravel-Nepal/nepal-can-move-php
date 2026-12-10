<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;

it('parses comments without a pk field', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode([
            [
                'orderid' => 134,
                'comments' => 'Test comment',
                'addedBy' => 'NCM Staff',
                'added_time' => '2019-11-02T16:43:15.687200+05:45',
            ],
        ], JSON_THROW_ON_ERROR)),
    ]);

    $comment = $ncm->getOrderComments(134)->first();

    expect($comment?->id)->toBeNull()
        ->and($comment?->orderid)->toBe(134)
        ->and($comment?->comments)->toBe('Test comment');
});

it('parses the pk field when present', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode([
            [
                'pk' => 9,
                'orderid' => 134,
                'comments' => 'Test comment',
                'addedBy' => 'Vendor',
                'added_time' => '2019-11-02T16:43:15.687200+05:45',
            ],
        ], JSON_THROW_ON_ERROR)),
    ]);

    expect($ncm->getOrderComments(134)->first()?->id)->toBe(9);
});
