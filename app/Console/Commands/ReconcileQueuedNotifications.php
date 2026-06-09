<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\NotificationStatus;
use App\Jobs\SendNotification;
use App\Models\Notification;
use Illuminate\Console\Command;

/**
 * The lightweight "outbox relay".
 *
 * The notifications table doubles as an outbox: a row in `queued` whose
 * broker message was never published (crash between commit and publish,
 * or a lost message) is re-published here. Re-publishing is safe because
 * the send job's status guard makes a duplicate a no-op.
 */
final class ReconcileQueuedNotifications extends Command
{
    protected $signature = 'notifications:reconcile
        {--older-than=300 : Only re-publish rows queued at least this many seconds ago}
        {--limit=1000 : Maximum number of rows to re-publish per run}';

    protected $description = 'Re-publish notifications stuck in the queued state (outbox relay).';

    public function handle(): int
    {
        $cutoff = now()->subSeconds((int) $this->option('older-than'));

        $stuck = Notification::query()
            ->where('status', NotificationStatus::Queued)
            ->where('queued_at', '<=', $cutoff)
            ->limit((int) $this->option('limit'))
            ->get(['id', 'type']);

        foreach ($stuck as $notification) {
            SendNotification::dispatch($notification->getKey())
                ->onQueue($notification->type->queue());
        }

        $this->info("Re-published {$stuck->count()} stuck notification(s).");

        return self::SUCCESS;
    }
}
