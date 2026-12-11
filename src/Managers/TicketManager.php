<?php

declare(strict_types=1);

namespace LaravelNepal\NCM\Managers;

use LaravelNepal\NCM\Enums\TicketType;
use LaravelNepal\NCM\Exceptions\NCMException;

trait TicketManager
{
    /**
     * Create a general support ticket.
     *
     * @param  string|null  $branch  Pickup branch name, required when the ticket type is Pickup.
     *
     * @throws NCMException
     */
    public function createSupportTicket(TicketType $ticketType, string $message, ?string $branch = null): bool
    {
        $payload = [
            'ticket_type' => $ticketType->value,
            'message' => $message,
        ];

        if ($branch !== null) {
            $payload['branch'] = $branch;
        }

        $this->client->post('/v2/vendor/ticket/create/new', $payload);

        return true;
    }

    /**
     * Create a Cash on Delivery (COD) transfer request ticket.
     *
     * @return int The ticket ID created for the COD transfer request.
     *
     * @throws NCMException
     */
    public function createCODTransferTicket(
        string $bankName,
        string $accountHolderName,
        string $accountNumber,
    ): int {
        /** @var array{'message': string, 'ticket': int} $response */
        $response = $this->client->post('/v2/vendor/ticket/cod/create', [
            'bankName' => $bankName,
            'bankAccountName' => $accountHolderName,
            'bankAccountNumber' => $accountNumber,
        ]);

        return $response['ticket'];
    }

    /**
     * Close a ticket by its ID.
     *
     * @throws NCMException
     */
    public function closeTicket(int $ticketId): bool
    {
        $this->client->post('/v2/vendor/ticket/close/'.$ticketId);

        return true;
    }

    /**
     * Fetch a ticket with its vendor visible responses.
     *
     * @return array<string, mixed>
     *
     * @throws NCMException
     */
    public function getTicketDetail(int $ticketId): array
    {
        /** @var array<string, mixed> $response */
        $response = $this->client->get('/v1/tickets/'.$ticketId.'/detail');

        return $response;
    }

    /**
     * Add a vendor response to a ticket. A closed ticket is reopened by the API.
     *
     * @return array<string, mixed>
     *
     * @throws NCMException
     */
    public function respondToTicket(int $ticketId, string $message): array
    {
        /** @var array<string, mixed> $response */
        $response = $this->client->post('/v1/vendor/tickets/'.$ticketId.'/response', [
            'message' => $message,
        ]);

        return $response;
    }
}
