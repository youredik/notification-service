<?php

declare(strict_types=1);

namespace App\Gateways\Mock;

use App\Contracts\NotificationGateway;
use App\Enums\Channel;
use App\Gateways\Exceptions\InvalidRecipientException;
use App\Gateways\Exceptions\TransientGatewayException;
use App\Gateways\GatewayResult;
use Illuminate\Support\Str;

/**
 * Base for the in-memory provider stubs the task asks for.
 *
 * Simulates the two failure modes a real gateway exhibits:
 *   - invalid recipient  -> permanent error (never retried)
 *   - brief unavailability -> transient error (retried with back-off)
 *
 * Failure/latency rates are configurable and default to 0 so the demo is
 * deterministic; tests drive them explicitly via a scripted gateway.
 */
abstract class MockGateway implements NotificationGateway
{
    public function __construct(
        protected readonly float $transientFailureRate = 0.0,
        protected readonly int $latencyMs = 0,
    ) {}

    final public function send(string $recipient, array $payload, string $idempotencyKey): GatewayResult
    {
        if (! $this->isValidRecipient($recipient)) {
            throw new InvalidRecipientException(
                sprintf('Invalid %s recipient: %s', $this->channel()->value, $recipient)
            );
        }

        $this->simulateLatency();

        if ($this->shouldFailTransiently()) {
            throw new TransientGatewayException(
                sprintf('%s gateway temporarily unavailable', $this->provider())
            );
        }

        return new GatewayResult(
            provider: $this->provider(),
            providerMessageId: $this->provider().'_'.Str::uuid()->toString(),
        );
    }

    abstract public function channel(): Channel;

    abstract protected function provider(): string;

    abstract protected function isValidRecipient(string $recipient): bool;

    private function shouldFailTransiently(): bool
    {
        return $this->transientFailureRate > 0.0
            && (mt_rand() / mt_getrandmax()) < $this->transientFailureRate;
    }

    private function simulateLatency(): void
    {
        if ($this->latencyMs > 0) {
            usleep($this->latencyMs * 1000);
        }
    }
}
