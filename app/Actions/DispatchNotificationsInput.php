<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\Channel;
use App\Enums\NotificationType;

/**
 * Validated input for a mass-dispatch request.
 *
 * @phpstan-type MessagePayload array<string, mixed>
 */
final readonly class DispatchNotificationsInput
{
    /**
     * @param  array<string, mixed>  $payload  channel-specific message body
     * @param  list<string>  $recipients
     */
    public function __construct(
        public Channel $channel,
        public NotificationType $type,
        public array $payload,
        public array $recipients,
        public ?string $idempotencyKey,
    ) {}
}
