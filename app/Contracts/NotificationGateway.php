<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\Channel;
use App\Gateways\Exceptions\InvalidRecipientException;
use App\Gateways\Exceptions\TransientGatewayException;
use App\Gateways\GatewayResult;

/**
 * Port for an external delivery provider (SMS / Email gateway).
 *
 * This is the one true integration seam of the service, so it is the
 * thing we abstract — real providers are swapped for in-memory mocks
 * in development and tests. Everything else uses idiomatic Laravel.
 */
interface NotificationGateway
{
    /**
     * Hand a message off to the provider.
     *
     * Implementations MUST treat $idempotencyKey as a dedup key so that a
     * redelivered message is collapsed downstream (idempotent receiver) —
     * this is what makes effectively-once delivery possible.
     *
     * @param  array<string, mixed>  $payload  channel-specific body (sms: text; email: subject+body)
     *
     * @throws InvalidRecipientException permanent failure — must not be retried
     * @throws TransientGatewayException temporary failure — safe to retry
     */
    public function send(string $recipient, array $payload, string $idempotencyKey): GatewayResult;

    /**
     * Channel this gateway serves.
     */
    public function channel(): Channel;
}
