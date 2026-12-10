<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;

it('returns true when the webhook test succeeds', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode(['success' => true, 'status_code' => 200, 'response' => 'OK'], JSON_THROW_ON_ERROR)),
    ]);

    expect($ncm->testWebhookUrl('https://example.com/webhook'))->toBeTrue();
});

it('returns false when the webhook endpoint answers with an error status', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode(['success' => true, 'status_code' => 400, 'response' => 'Bad Request'], JSON_THROW_ON_ERROR)),
    ]);

    expect($ncm->testWebhookUrl('https://example.com/webhook'))->toBeFalse();
});

it('returns false when the webhook endpoint cannot be reached', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode(['success' => false, 'error' => 'Request timed out.'], JSON_THROW_ON_ERROR)),
    ]);

    expect($ncm->testWebhookUrl('https://example.com/webhook'))->toBeFalse();
});
