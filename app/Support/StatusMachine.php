<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\NotificationStatus;

/**
 * Guards the allowed status transitions for a notification.
 *
 * Late or duplicate provider receipts are a fact of life in distributed
 * systems, so every transition is validated here: a notification that is
 * already "delivered" must never be dragged back to "sent", etc.
 */
final class StatusMachine
{
    /**
     * @var array<string, list<NotificationStatus>>
     */
    private const array TRANSITIONS = [
        'queued' => [NotificationStatus::Sent, NotificationStatus::Rejected],
        'sent' => [NotificationStatus::Delivered, NotificationStatus::Rejected],
        'delivered' => [],
        'rejected' => [],
    ];

    public static function canTransition(NotificationStatus $from, NotificationStatus $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from->value], true);
    }
}
