<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;

function labelPayload(int $orderId = 346844): array
{
    return [
        'orderid' => $orderId,
        'delivery_type' => 'Home',
        'cod_charge' => '1500.00',
        'from_branch' => ['name' => 'TINKUNE', 'code' => 'TINK1', 'district' => 'Kathmandu'],
        'to_branch' => ['name' => 'BIRATNAGAR', 'code' => 'BIRA1', 'district' => 'Morang'],
        'from' => ['name' => 'Vendor Name', 'phone' => '9841000000', 'phone2' => ''],
        'receiver' => ['name' => 'John Doe', 'phone' => '9847000000', 'phone2' => '', 'address' => 'Baneshwor, Kathmandu'],
        'description' => ['description' => 'Blue jeans', 'delivery_instruction' => 'Handle carefully', 'handling' => 'Non-Fragile', 'vendor_orderid' => 'VREF-123'],
    ];
}

it('returns label data for a single order', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode(labelPayload(), JSON_THROW_ON_ERROR)),
    ], $mock);

    $label = $ncm->getOrderLabel(346844);

    expect($label)->toMatchArray([
        'orderid' => 346844,
        'delivery_type' => 'Home',
        'cod_charge' => '1500.00',
    ])->and($mock->getLastRequest()?->getUri()->getPath())->toBe('/api/v2/vendor/order/label/346844');
});
