<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use LaravelNepal\NCM\Data\Customer;

it('returns a paginated customer list', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode([
            'count' => 320,
            'next' => 'https://demo.nepalcanmove.com/api/v2/vendor/customers?page=2',
            'previous' => null,
            'results' => [
                ['id' => 109523, 'name' => 'John Doe', 'phone' => '9841234567', 'address' => 'Baneshwor, Kathmandu'],
                ['id' => 109524, 'name' => 'Jane Smith', 'phone' => '9807654321', 'address' => ''],
            ],
        ], JSON_THROW_ON_ERROR)),
    ], $mock);

    $customers = $ncm->getCustomers(name: 'John', phone: '9841');

    expect($customers)->toHaveCount(2)
        ->and($customers->first())->toBeInstanceOf(Customer::class)
        ->and($customers->first()?->address)->toBe('Baneshwor, Kathmandu');

    parse_str($mock->getLastRequest()?->getUri()->getQuery() ?? '', $query);

    expect($query)->toEqual(['name' => 'John', 'phone' => '9841', 'page' => '1', 'page_size' => '25']);
});
