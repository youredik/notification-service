<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $batch_id
 * @property string $recipient
 * @property Channel $channel
 * @property NotificationType $type
 * @property NotificationStatus $status
 * @property string $dedup_key
 * @property ?string $provider
 * @property ?string $provider_message_id
 * @property int $attempts
 * @property ?string $last_error
 * @property ?CarbonImmutable $queued_at
 * @property ?CarbonImmutable $sent_at
 * @property ?CarbonImmutable $delivered_at
 * @property ?CarbonImmutable $failed_at
 */
class Notification extends Model
{
    use HasUuids;

    protected $fillable = [
        'batch_id',
        'recipient',
        'channel',
        'type',
        'status',
        'dedup_key',
        'provider',
        'provider_message_id',
        'attempts',
        'last_error',
        'queued_at',
        'sent_at',
        'delivered_at',
        'failed_at',
    ];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'type' => NotificationType::class,
            'status' => NotificationStatus::class,
            'attempts' => 'integer',
            'queued_at' => 'immutable_datetime',
            'sent_at' => 'immutable_datetime',
            'delivered_at' => 'immutable_datetime',
            'failed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<NotificationBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(NotificationBatch::class, 'batch_id');
    }

    /**
     * @return HasMany<NotificationStatusEvent, $this>
     */
    public function statusEvents(): HasMany
    {
        return $this->hasMany(NotificationStatusEvent::class, 'notification_id');
    }
}
