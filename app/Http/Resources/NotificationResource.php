<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Notification
 */
final class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Notification $notification */
        $notification = $this->resource;

        return [
            'id' => $notification->getKey(),
            'batch_id' => $notification->batch_id,
            'recipient' => $notification->recipient,
            'channel' => $notification->channel->value,
            'type' => $notification->type->value,
            'status' => $notification->status->value,
            'provider' => $notification->provider,
            'provider_message_id' => $notification->provider_message_id,
            'attempts' => $notification->attempts,
            'last_error' => $notification->last_error,
            'timestamps' => [
                'queued_at' => $notification->queued_at?->toIso8601String(),
                'sent_at' => $notification->sent_at?->toIso8601String(),
                'delivered_at' => $notification->delivered_at?->toIso8601String(),
                'failed_at' => $notification->failed_at?->toIso8601String(),
                'created_at' => $notification->created_at?->toIso8601String(),
            ],
            // Status history — only present when the relation is eager-loaded.
            'history' => NotificationStatusEventResource::collection($this->whenLoaded('statusEvents')),
        ];
    }
}
