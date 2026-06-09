<?php

declare(strict_types=1);

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Gateways\GatewayManager;
use App\Models\Notification;
use Tests\Support\RecordingGateway;

it('marks a notification delivered from a provider webhook', function (): void {
    $gateway = new RecordingGateway(Channel::Sms);
    $this->app->instance(GatewayManager::class, new GatewayManager([$gateway]));

    $id = dispatchOne(Channel::Sms, NotificationType::Transactional, '+79990003344');
    drainQueue();
    $providerMessageId = Notification::query()->findOrFail($id)->provider_message_id;

    $this->postJson('/api/v1/webhooks/mock-sms/delivery', [
        'provider_message_id' => $providerMessageId,
        'status' => 'delivered',
    ])->assertOk();

    expect(Notification::query()->findOrFail($id)->status)->toBe(NotificationStatus::Delivered);
});

it('ignores a receipt that would violate the status machine', function (): void {
    $gateway = new RecordingGateway(Channel::Sms);
    $this->app->instance(GatewayManager::class, new GatewayManager([$gateway]));

    $id = dispatchOne(Channel::Sms, NotificationType::Transactional, '+79990004455');
    drainQueue();
    $providerMessageId = Notification::query()->findOrFail($id)->provider_message_id;

    $this->postJson('/api/v1/webhooks/mock-sms/delivery', [
        'provider_message_id' => $providerMessageId, 'status' => 'delivered',
    ])->assertOk();

    // A late "rejected" receipt must not drag a terminal "delivered" back.
    $this->postJson('/api/v1/webhooks/mock-sms/delivery', [
        'provider_message_id' => $providerMessageId, 'status' => 'rejected',
    ])->assertStatus(404);

    expect(Notification::query()->findOrFail($id)->status)->toBe(NotificationStatus::Delivered);
});

it('returns 404 for an unknown provider_message_id', function (): void {
    $this->postJson('/api/v1/webhooks/mock-sms/delivery', [
        'provider_message_id' => 'does-not-exist',
        'status' => 'delivered',
    ])->assertStatus(404);
});
