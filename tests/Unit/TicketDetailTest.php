<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;

function ticketDetailPayload(): array
{
    return [
        'success' => true,
        'ticket' => [
            'id' => 2639,
            'ticket_type' => 'Pickup',
            'message' => 'No. of Packets: 5',
            'added_on' => '2026-04-09T11:28:00+05:45',
            'status' => false,
            'comment' => '',
            'attachment' => null,
            'branch' => 'BUTWAL',
            'closed_on' => null,
            'vendor' => ['id' => 629, 'name' => 'Vendor NCM', 'location' => '27.700769,85.300140'],
            'assigned_to' => ['id' => 43, 'name' => 'Ram Logistics'],
            'closed_by' => ['id' => null, 'name' => null],
        ],
        'responses' => [],
    ];
}

it('returns the ticket detail', function () {
    $ncm = ncmMock([
        new Response(200, [], json_encode(ticketDetailPayload(), JSON_THROW_ON_ERROR)),
    ], $mock);

    $detail = $ncm->getTicketDetail(2639);

    expect($detail['ticket']['id'])->toBe(2639)
        ->and($detail['ticket']['branch'])->toBe('BUTWAL')
        ->and($mock->getLastRequest()?->getUri()->getPath())->toBe('/api/v1/tickets/2639/detail');
});

it('sends a vendor response to a ticket', function () {
    $ncm = ncmMock([
        new Response(201, [], json_encode([
            'success' => true,
            'ticket_id' => 2639,
            'response' => [
                'id' => 902,
                'message' => 'Please check this update from vendor side.',
                'added_on' => '2026-04-09T12:35:10+05:45',
                'vendor_display' => true,
                'added_by' => ['id' => 629, 'name' => 'Vendor NCM'],
            ],
        ], JSON_THROW_ON_ERROR)),
    ], $mock);

    $response = $ncm->respondToTicket(2639, 'Please check this update from vendor side.');

    expect($response['ticket_id'])->toBe(2639)
        ->and($response['response']['vendor_display'])->toBeTrue()
        ->and($mock->getLastRequest()?->getUri()->getPath())->toBe('/api/v1/vendor/tickets/2639/response');

    expect(json_decode((string) $mock->getLastRequest()?->getBody(), true))
        ->toBe(['message' => 'Please check this update from vendor side.']);
});
