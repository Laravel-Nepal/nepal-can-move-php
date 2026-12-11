<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;

it('returns an empty collection when the order has no comments', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode(['detail' => 'No comments found.'], JSON_THROW_ON_ERROR)),
    ]);

    expect($ncm->getOrderComments(5527))->toBeEmpty();
});

it('parses comments from the documented payload', function () {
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

    $comment = $ncm->getOrderComments(134)->first();

    expect($comment?->id)->toBe(9)
        ->and($comment?->orderid)->toBe(134)
        ->and($comment?->comments)->toBe('Test comment');
});
