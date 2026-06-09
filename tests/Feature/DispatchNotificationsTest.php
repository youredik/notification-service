<?php

declare(strict_types=1);

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Gateways\GatewayManager;
use App\Models\Notification;
use App\Models\NotificationBatch;
use Tests\Support\RecordingGateway;

it('runs the whole chain: dispatch -> queue -> worker -> gateway -> status -> delivery', function (): void {
    $gateway = new RecordingGateway(Channel::Sms);
    $this->app->instance(GatewayManager::class, new GatewayManager([$gateway]));

    $response = $this->withHeaders(['Idempotency-Key' => 'chain-1'])
        ->postJson('/api/v1/notifications', [
            'channel' => 'sms',
            'type' => 'transactional',
            'message' => ['text' => 'Маршрут изменён: рейс 42'],
            'recipients' => ['+79991234567'],
        ]);

    $response->assertStatus(202)
        ->assertJsonPath('accepted', 1)
        ->assertJsonPath('status', 'queued');

    $batchId = $response->json('batch_id');

    // Persisted as queued; nothing has reached the gateway yet.
    expect($gateway->callCount())->toBe(0);
    $this->assertDatabaseHas('notifications', [
        'batch_id' => $batchId,
        'recipient' => '+79991234567',
        'status' => 'queued',
    ]);

    // Consume from the real broker.
    drainQueue();

    // Correct provider, correct recipient; DB advanced to sent + audit event.
    expect($gateway->callCount())->toBe(1)
        ->and($gateway->calls[0]['recipient'])->toBe('+79991234567');

    $notification = Notification::query()->where('recipient', '+79991234567')->firstOrFail();
    expect($notification->status)->toBe(NotificationStatus::Sent)
        ->and($notification->provider_message_id)->not->toBeNull();

    $this->assertDatabaseHas('notification_status_events', [
        'notification_id' => $notification->getKey(),
        'from_status' => 'queued',
        'to_status' => 'sent',
    ]);

    // Provider confirms delivery via the webhook → terminal "delivered".
    $this->postJson('/api/v1/webhooks/mock-sms/delivery', [
        'provider_message_id' => $notification->provider_message_id,
        'status' => 'delivered',
    ])->assertOk();

    $notification->refresh();
    expect($notification->status)->toBe(NotificationStatus::Delivered)
        ->and($notification->statusEvents()->count())->toBe(2);
});

it('fans one request out to many recipients', function (): void {
    $gateway = new RecordingGateway(Channel::Email);
    $this->app->instance(GatewayManager::class, new GatewayManager([$gateway]));

    $this->withHeaders(['Idempotency-Key' => 'fan-1'])
        ->postJson('/api/v1/notifications', [
            'channel' => 'email',
            'type' => 'marketing',
            'message' => ['subject' => 'Hi', 'body' => 'Promo'],
            'recipients' => ['a@example.com', 'b@example.com', 'c@example.com'],
        ])->assertStatus(202)->assertJsonPath('accepted', 3);

    expect(Notification::query()->count())->toBe(3);

    drainQueue();

    expect($gateway->callCount())->toBe(3)
        ->and(Notification::query()->where('status', 'sent')->count())->toBe(3);
});

it('deduplicates dispatch requests by Idempotency-Key', function (): void {
    $payload = [
        'channel' => 'sms',
        'type' => 'marketing',
        'message' => ['text' => 'promo'],
        'recipients' => ['+79991234567', '+79997654321'],
    ];

    $first = $this->withHeaders(['Idempotency-Key' => 'dup-1'])->postJson('/api/v1/notifications', $payload);
    $second = $this->withHeaders(['Idempotency-Key' => 'dup-1'])->postJson('/api/v1/notifications', $payload);

    $first->assertStatus(202);
    $second->assertStatus(202);

    expect($second->json('batch_id'))->toBe($first->json('batch_id'))
        ->and(NotificationBatch::query()->count())->toBe(1)
        ->and(Notification::query()->count())->toBe(2); // not doubled to 4
});

it('rejects a reused Idempotency-Key carrying a different body', function (): void {
    $this->withHeaders(['Idempotency-Key' => 'reuse-1'])->postJson('/api/v1/notifications', [
        'channel' => 'sms', 'type' => 'marketing', 'message' => ['text' => 'a'], 'recipients' => ['+79991234567'],
    ])->assertStatus(202);

    $this->withHeaders(['Idempotency-Key' => 'reuse-1'])->postJson('/api/v1/notifications', [
        'channel' => 'sms', 'type' => 'marketing', 'message' => ['text' => 'different'], 'recipients' => ['+79991234567'],
    ])->assertStatus(422);
});

it('requires an Idempotency-Key header', function (): void {
    $this->postJson('/api/v1/notifications', [
        'channel' => 'sms', 'type' => 'marketing', 'message' => ['text' => 'a'], 'recipients' => ['+79991234567'],
    ])->assertStatus(400);
});

it('validates the payload and answers with problem+json', function (): void {
    $this->withHeaders(['Idempotency-Key' => 'bad-1'])->postJson('/api/v1/notifications', [
        'channel' => 'pigeon',
        'type' => 'transactional',
        'message' => [],
        'recipients' => [],
    ])->assertStatus(422)->assertJsonPath('status', 422);
});
