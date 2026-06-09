<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Business type of a notification. Drives traffic prioritisation:
 * transactional messages (access codes, urgent route changes) must
 * bypass marketing campaigns, so they are routed to a dedicated queue.
 */
enum NotificationType: string
{
    case Transactional = 'transactional';
    case Marketing = 'marketing';

    /**
     * Name of the RabbitMQ queue this type is published to.
     * The worker drains "high" before "default", so transactional
     * traffic always overtakes marketing traffic.
     */
    public function queue(): string
    {
        return match ($this) {
            self::Transactional => 'high',
            self::Marketing => 'default',
        };
    }
}
