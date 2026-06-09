<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Notification;
use App\Support\NotificationStatusUpdater;

/**
 * Applies an asynchronous delivery receipt (DLR) from a provider, whether
 * it arrives via the real webhook or the simulated callback job. Both
 * paths funnel through here so the transition rules live in one place.
 */
final class RecordDeliveryReceipt
{
    public function __construct(private readonly NotificationStatusUpdater $updater) {}

    public function handle(string $providerMessageId, string $status, ?string $reason = null): bool
    {
        $notification = Notification::query()
            ->where('provider_message_id', $providerMessageId)
            ->first();

        if ($notification === null) {
            return false;
        }

        return match ($status) {
            'delivered' => $this->updater->markDelivered($notification, ['source' => 'provider_receipt']),
            'rejected' => $this->updater->markRejected(
                $notification,
                $reason ?? 'Rejected by provider',
                ['source' => 'provider_receipt'],
            ),
            default => false,
        };
    }
}
