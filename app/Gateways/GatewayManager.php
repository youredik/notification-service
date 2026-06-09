<?php

declare(strict_types=1);

namespace App\Gateways;

use App\Contracts\NotificationGateway;
use App\Enums\Channel;
use App\Providers\GatewayServiceProvider;
use InvalidArgumentException;

/**
 * Resolves the right gateway for a channel. Registered with the concrete
 * gateways in {@see GatewayServiceProvider}.
 */
final class GatewayManager
{
    /**
     * @var array<string, NotificationGateway>
     */
    private array $gateways = [];

    /**
     * @param  iterable<NotificationGateway>  $gateways
     */
    public function __construct(iterable $gateways)
    {
        foreach ($gateways as $gateway) {
            $this->gateways[$gateway->channel()->value] = $gateway;
        }
    }

    public function for(Channel $channel): NotificationGateway
    {
        return $this->gateways[$channel->value]
            ?? throw new InvalidArgumentException("No gateway registered for channel: {$channel->value}");
    }
}
