<?php

declare(strict_types=1);

use App\Enums\Channel;
use App\Enums\NotificationType;
use App\Gateways\GatewayManager;
use Tests\Support\RecordingGateway;

it('returns a subscriber\'s notifications with their current status', function (): void {
    $gateway = new RecordingGateway(Channel::Sms);
    $this->app->instance(GatewayManager::class, new GatewayManager([$gateway]));

    $recipient = '+79990001122';
    dispatchOne(Channel::Sms, NotificationType::Transactional, $recipient);
    dispatchOne(Channel::Sms, NotificationType::Marketing, $recipient);
    drainQueue();

    $response = $this->getJson("/api/v1/subscribers/{$recipient}/notifications")
        ->assertOk()
        ->assertJsonCount(2, 'data');

    expect($response->json('data.0.recipient'))->toBe($recipient)
        ->and($response->json('data.0.status'))->toBe('sent');
});

it('exposes a single notification together with its status history', function (): void {
    $gateway = new RecordingGateway(Channel::Sms);
    $this->app->instance(GatewayManager::class, new GatewayManager([$gateway]));

    $id = dispatchOne(Channel::Sms, NotificationType::Transactional, '+79990002233');
    drainQueue();

    $this->getJson("/api/v1/notifications/{$id}")
        ->assertOk()
        ->assertJsonPath('data.id', $id)
        ->assertJsonPath('data.status', 'sent')
        ->assertJsonPath('data.history.0.from', 'queued')
        ->assertJsonPath('data.history.0.to', 'sent');
});

it('returns 404 for an unknown notification', function (): void {
    $this->getJson('/api/v1/notifications/00000000-0000-0000-0000-000000000000')
        ->assertStatus(404)
        ->assertJsonPath('status', 404);
});
