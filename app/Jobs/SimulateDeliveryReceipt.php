<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\RecordDeliveryReceipt;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Stands in for a real provider's asynchronous delivery receipt (DLR).
 *
 * It funnels through the exact same use case the public webhook uses, so
 * the sent -> delivered (or sent -> rejected) transition is exercised end
 * to end without an actual external callback.
 */
final class SimulateDeliveryReceipt implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $notificationId,
        public readonly string $provider,
        public readonly string $providerMessageId,
    ) {}

    public function handle(RecordDeliveryReceipt $recorder): void
    {
        $rejectionRate = (float) config('notifications.delivery_receipt.rejection_rate', 0.0);
        $rejected = $rejectionRate > 0.0 && (mt_rand() / mt_getrandmax()) < $rejectionRate;

        $recorder->handle(
            $this->providerMessageId,
            $rejected ? 'rejected' : 'delivered',
            $rejected ? 'Rejected by provider (simulated)' : null,
        );
    }
}
