<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use LaravelNepal\NCM\Data\Order;
use LaravelNepal\NCM\Exceptions\NCMException;
use LaravelNepal\NCM\NCM;

uses()->in('Feature');

function ncm(): NCM
{
    $apiKey = getenv('NCM_TOKEN') ?: 'fake-token';

    if (! $apiKey) {
        throw new NCMException('NCM API token is not set in testing environment.');
    }

    $baseUrl = 'https://demo.nepalcanmove.com/api/';

    return new NCM($apiKey, $baseUrl);
}

/**
 * Build an NCM instance backed by a mocked Guzzle handler, so endpoint tests
 * never hit the live API. Pass $mock by reference to inspect sent requests.
 *
 * @param  array<int, GuzzleHttp\Promise\PromiseInterface|Throwable>  $responses
 */
function ncmMock(array $responses, ?MockHandler &$mock = null): NCM
{
    $mock = new MockHandler($responses);

    $client = new Client([
        'base_uri' => 'https://demo.nepalcanmove.com/api/',
        'handler' => HandlerStack::create($mock),
    ]);

    return new NCM('test-token', null, $client);
}

expect()->extend('toBeValidOrder', function () {
    return $this->toBeInstanceOf(Order::class)
        ->toHaveKey('id')
        ->id->toBeInt()->toBeGreaterThan(0);
});
