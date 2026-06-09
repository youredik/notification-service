<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\NotificationStatusEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin NotificationStatusEvent
 */
final class NotificationStatusEventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var NotificationStatusEvent $event */
        $event = $this->resource;

        return [
            'from' => $event->from_status?->value,
            'to' => $event->to_status->value,
            'reason' => $event->reason,
            'context' => $event->context,
            'at' => $event->created_at?->toIso8601String(),
        ];
    }
}
