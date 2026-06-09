<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Lifecycle status of a single notification.
 *
 *   queued    — accepted and waiting to be sent
 *   sent      — handed off to the gateway/provider
 *   delivered — delivery confirmed by the provider (async receipt)
 *   rejected  — permanently failed (invalid recipient, retries exhausted, ...)
 */
enum NotificationStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Rejected = 'rejected';

    /**
     * Terminal statuses can never transition to anything else.
     */
    public function isTerminal(): bool
    {
        return match ($this) {
            self::Delivered, self::Rejected => true,
            self::Queued, self::Sent => false,
        };
    }
}
