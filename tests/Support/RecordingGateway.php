<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Contracts\NotificationGateway;
use App\Enums\Channel;
use App\Gateways\GatewayResult;
use Closure;

/**
 * Deterministic, scriptable gateway double for integration tests.
 *
 * It records every call (so a test can assert "the right provider was
 * called with the right recipient") and lets the test script the outcome
 * — success, transient failure, or invalid recipient.
 */
final class RecordingGateway implements NotificationGateway
{
    /**
     * @var list<array{recipient: string, payload: array<string, mixed>, idempotencyKey: string}>
     */
    public array $calls = [];

    private readonly Closure $behavior;

    /**
     * @param  (Closure(string, array<string, mixed>, string): GatewayResult)|null  $behavior
     */
    public function __construct(
        private readonly Channel $channel,
        ?Closure $behavior = null,
    ) {
        $this->behavior = $behavior ?? static fn (): GatewayResult => new GatewayResult(
            'test-gateway',
            'msg_'.bin2hex(random_bytes(8)),
        );
    }

    public function send(string $recipient, array $payload, string $idempotencyKey): GatewayResult
    {
        $this->calls[] = [
            'recipient' => $recipient,
            'payload' => $payload,
            'idempotencyKey' => $idempotencyKey,
        ];

        return ($this->behavior)($recipient, $payload, $idempotencyKey);
    }

    public function channel(): Channel
    {
        return $this->channel;
    }

    public function callCount(): int
    {
        return count($this->calls);
    }
}
