<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\NotificationStatus;
use App\Jobs\SendNotification;
use App\Models\Notification;
use App\Models\NotificationBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Accepts a mass-dispatch request and turns it into durable work.
 *
 * The HTTP request stays fast: it only persists the batch + one row per
 * recipient (status=queued) and hands a job per recipient to the broker.
 * The actual provider calls happen asynchronously in the worker.
 *
 * Persistence and publishing are wrapped in a transaction and the jobs
 * are dispatched afterCommit(), so a crash mid-write never leaves a job
 * pointing at a row that does not exist. The queued rows themselves act
 * as the outbox: the reconcile command re-publishes any that never made
 * it onto the broker.
 */
final class DispatchNotifications
{
    public function handle(DispatchNotificationsInput $input): NotificationBatch
    {
        $chunkSize = (int) config('notifications.dispatch.chunk', 500);

        return DB::transaction(function () use ($input, $chunkSize): NotificationBatch {
            $batch = NotificationBatch::query()->create([
                'idempotency_key' => $input->idempotencyKey,
                'channel' => $input->channel,
                'type' => $input->type,
                'payload' => $input->payload,
                'total' => count($input->recipients),
            ]);

            $queue = $input->type->queue();
            $now = now();

            foreach (array_chunk($input->recipients, $chunkSize) as $chunk) {
                $rows = [];
                $ids = [];

                foreach ($chunk as $recipient) {
                    $id = (string) Str::orderedUuid();
                    $ids[] = $id;
                    $rows[] = [
                        'id' => $id,
                        'batch_id' => $batch->getKey(),
                        'recipient' => $recipient,
                        'channel' => $input->channel->value,
                        'type' => $input->type->value,
                        'status' => NotificationStatus::Queued->value,
                        'dedup_key' => $this->dedupKey($input, (string) $batch->getKey(), $recipient),
                        'attempts' => 0,
                        'queued_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                Notification::query()->insert($rows);

                foreach ($ids as $id) {
                    SendNotification::dispatch($id)->onQueue($queue)->afterCommit();
                }
            }

            return $batch;
        });
    }

    private function dedupKey(DispatchNotificationsInput $input, string $batchId, string $recipient): string
    {
        return hash('sha256', implode('|', [
            $input->idempotencyKey ?? $batchId,
            $input->channel->value,
            $recipient,
        ]));
    }
}
