<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Models\NotificationStatusEvent;
use Illuminate\Support\Facades\DB;

/**
 * The single place where a notification's status ever changes.
 *
 * Every transition is taken under a row lock and validated by the
 * {@see StatusMachine}. A transition that is not allowed from the current
 * persisted status is a no-op that returns false — which is exactly the
 * idempotency guard for redelivered messages (markSent twice) and for
 * late/duplicate provider receipts (markDelivered after delivered).
 */
final class NotificationStatusUpdater
{
    public function markSent(Notification $notification, string $provider, string $providerMessageId): bool
    {
        return $this->transition($notification, NotificationStatus::Sent, [
            'provider' => $provider,
            'provider_message_id' => $providerMessageId,
            'sent_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function markDelivered(Notification $notification, array $context = []): bool
    {
        return $this->transition($notification, NotificationStatus::Delivered, [
            'delivered_at' => now(),
        ], context: $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function markRejected(Notification $notification, string $reason, array $context = []): bool
    {
        return $this->transition($notification, NotificationStatus::Rejected, [
            'failed_at' => now(),
            'last_error' => $reason,
        ], reason: $reason, context: $context);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $context
     */
    private function transition(
        Notification $notification,
        NotificationStatus $to,
        array $attributes,
        ?string $reason = null,
        array $context = [],
    ): bool {
        return DB::transaction(function () use ($notification, $to, $attributes, $reason, $context): bool {
            $fresh = Notification::query()->lockForUpdate()->find($notification->getKey());

            if ($fresh === null) {
                return false;
            }

            $from = $fresh->status;

            if (! StatusMachine::canTransition($from, $to)) {
                return false;
            }

            $fresh->fill($attributes);
            $fresh->status = $to;
            $fresh->save();

            NotificationStatusEvent::query()->create([
                'notification_id' => $fresh->getKey(),
                'from_status' => $from,
                'to_status' => $to,
                'reason' => $reason,
                'context' => $context === [] ? null : $context,
            ]);

            // Keep the caller's in-memory instance consistent with the DB.
            $notification->setRawAttributes($fresh->getAttributes(), true);

            return true;
        });
    }
}
