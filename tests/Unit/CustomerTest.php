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

it('returns a customer with its order history', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode([
            'id' => 109523,
            'name' => 'John Doe',
            'phone' => '9841234567',
            'email' => 'john@example.com',
            'orders' => [
                [
                    'orderid' => 74821,
                    'created_date' => '2026-04-15T10:30:00+05:45',
                    'cod_charge' => '1500.00',
                    'delivery_charge' => '150.00',
                    'last_delivery_status' => 'Delivered',
                ],
            ],
        ], JSON_THROW_ON_ERROR)),
    ], $mock);

    $customer = $ncm->getCustomerDetail(109523);

    expect($customer)->toBeInstanceOf(Customer::class)
        ->and($customer->email)->toBe('john@example.com')
        ->and($customer->orders)->toHaveCount(1)
        ->and($mock->getLastRequest()?->getUri()->getPath())->toBe('/api/v2/vendor/customers/109523/detail');
});

it('returns delivery rating stats for a phone number', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode([
            'phone' => '9841234567',
            'total_orders' => 18,
            'total_delivered' => 15,
            'total_returned' => 3,
            'last_update' => null,
        ], JSON_THROW_ON_ERROR)),
    ], $mock);

    $ratings = $ncm->getCustomerRatings('9841234567');

    parse_str($mock->getLastRequest()?->getUri()->getQuery() ?? '', $query);

    expect($ratings)->toBe([
        'phone' => '9841234567',
        'total_orders' => 18,
        'total_delivered' => 15,
        'total_returned' => 3,
        'last_update' => null,
    ])->and($query)->toBe(['phone' => '9841234567']);
});
