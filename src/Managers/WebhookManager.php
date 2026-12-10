<?php

declare(strict_types=1);

namespace LaravelNepal\NCM\Managers;

use LaravelNepal\NCM\Data\StatusEvent;
use LaravelNepal\NCM\Exceptions\NCMException;

/** @phpstan-import-type StatusEventData from StatusEvent */
trait WebhookManager
{
    /**
     * Set the webhook URL for receiving order status updates.
     *
     * @throws NCMException
     */
    public function setWebhookUrl(string $url): bool
    {
        $this->client->post('/v2/vendor/webhook', [
            'webhook_url' => $url,
        ]);

        return true;
    }

    /**
     * Remove the webhook URL, stopping order status updates.
     *
     * @throws NCMException
     */
    public function removeWebhookUrl(): bool
    {
        return $this->setWebhookUrl('');
    }

    /**
     * Test whether the webhook URL is valid and can receive updates.
     *
     * @throws NCMException
     */
    public function testWebhookUrl(string $url): bool
    {
        /** @var array{'success'?: bool, 'status_code'?: int} $response */
        $response = $this->client->post('/v2/vendor/webhook/test', [
            'webhook_url' => $url,
        ]);

        if (($response['success'] ?? false) !== true) {
            return false;
        }

        $statusCode = $response['status_code'] ?? null;

        return is_int($statusCode) ? $statusCode >= 200 && $statusCode <= 299 : true;
    }

    /**
     * Parse raw incoming request data into a typed DTO.
     *
     * @param  StatusEventData  $response
     */
    public function parseWebhook(array $response): StatusEvent
    {
        return new StatusEvent($response, $this);
    }
}
