<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NotificationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $notification_id
 * @property ?NotificationStatus $from_status
 * @property NotificationStatus $to_status
 * @property ?string $reason
 * @property ?array<string, mixed> $context
 */
class NotificationStatusEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'notification_id',
        'from_status',
        'to_status',
        'reason',
        'context',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => NotificationStatus::class,
            'to_status' => NotificationStatus::class,
            'context' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Notification, $this>
     */
    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class, 'notification_id');
    }
}
