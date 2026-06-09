<?php

declare(strict_types=1);

namespace App\Gateways;

/**
 * Successful hand-off result returned by a gateway.
 */
final readonly class GatewayResult
{
    public function __construct(
        public string $provider,
        public string $providerMessageId,
    ) {}
}
