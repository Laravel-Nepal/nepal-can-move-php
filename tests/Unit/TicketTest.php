<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use LaravelNepal\NCM\Enums\TicketType;

it('sends the branch when creating a pickup ticket', function () {
    $ncm = ncmMock([
        new Response(201, [], json_encode(['message' => 'Ticket created', 'ticket' => 123], JSON_THROW_ON_ERROR)),
    ], $mock);

    expect($ncm->createSupportTicket(TicketType::Pickup, 'No. of Packets: 5', 'TINKUNE'))->toBeTrue();

    $payload = json_decode((string) $mock->getLastRequest()?->getBody(), true);

    expect($payload)->toMatchArray([
        'ticket_type' => 'Pickup',
        'message' => 'No. of Packets: 5',
        'branch' => 'TINKUNE',
    ]);

    expect($mock->getLastRequest()?->getUri()->getPath())->toBe('/api/v2/vendor/ticket/create/new');
});

it('omits the branch for non pickup tickets', function () {
    $ncm = ncmMock([
        new Response(201, [], json_encode(['message' => 'Ticket created', 'ticket' => 124], JSON_THROW_ON_ERROR)),
    ], $mock);

    expect($ncm->createSupportTicket(TicketType::General, 'Help'))->toBeTrue();

    $payload = json_decode((string) $mock->getLastRequest()?->getBody(), true);

    expect($payload)->not->toHaveKey('branch');
});
