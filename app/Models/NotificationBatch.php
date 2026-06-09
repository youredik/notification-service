<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Channel;
use App\Enums\NotificationType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property ?string $idempotency_key
 * @property Channel $channel
 * @property NotificationType $type
 * @property array<string, mixed> $payload
 * @property int $total
 */
class NotificationBatch extends Model
{
    use HasUuids;

    protected $fillable = [
        'idempotency_key',
        'channel',
        'type',
        'payload',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'type' => NotificationType::class,
            'payload' => 'array',
            'total' => 'integer',
        ];
    }

    /**
     * @return HasMany<Notification, $this>
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'batch_id');
    }
}
