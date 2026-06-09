<?php

declare(strict_types=1);

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Gateways\Exceptions\InvalidRecipientException;
use App\Gateways\Exceptions\TransientGatewayException;
use App\Gateways\GatewayManager;
use App\Gateways\GatewayResult;
use App\Jobs\SendNotification;
use App\Models\Notification;
use Tests\Support\RecordingGateway;

it('retries a transient gateway failure with back-off, then succeeds', function (): void {
    config(['notifications.retry.backoff' => [0, 0, 0]]); // immediate retries under test

    $attempts = 0;
    $gateway = new RecordingGateway(Channel::Sms, function () use (&$attempts): GatewayResult {
        $attempts++;
        if ($attempts < 3) {
            throw new TransientGatewayException('temporarily unavailable');
        }

        return new GatewayResult('mock-sms', 'msg_ok');
    });
    $this->app->instance(GatewayManager::class, new GatewayManager([$gateway]));

    $id = dispatchOne(Channel::Sms, NotificationType::Transactional, '+79991112233');
    drainQueue();

    $notification = Notification::query()->findOrFail($id);
    expect($attempts)->toBe(3)
        ->and($notification->status)->toBe(NotificationStatus::Sent)
        ->and($notification->attempts)->toBe(3);
});

it('rejects once the retry budget is exhausted', function (): void {
    config(['notifications.retry.backoff' => [0, 0, 0]]);

    $gateway = new RecordingGateway(Channel::Sms, function (): GatewayResult {
        throw new TransientGatewayException('always down');
    });
    $this->app->instance(GatewayManager::class, new GatewayManager([$gateway]));

    $id = dispatchOne(Channel::Sms, NotificationType::Transactional, '+79991112233');
    drainQueue();

    $notification = Notification::query()->findOrFail($id);
    expect($notification->status)->toBe(NotificationStatus::Rejected)
        ->and($notification->attempts)->toBe(3)
        ->and($gateway->callCount())->toBe(3);
});

it('rejects an invalid recipient immediately, without retrying', function (): void {
    $gateway = new RecordingGateway(Channel::Sms, function (): GatewayResult {
        throw new InvalidRecipientException('bad number');
    });
    $this->app->instance(GatewayManager::class, new GatewayManager([$gateway]));

    $id = dispatchOne(Channel::Sms, NotificationType::Transactional, 'not-a-number');
    drainQueue();

    $notification = Notification::query()->findOrFail($id);
    expect($notification->status)->toBe(NotificationStatus::Rejected)
        ->and($notification->attempts)->toBe(1); // no retries
});

it('never sends twice when the broker redelivers a message (effectively-once)', function (): void {
    $gateway = new RecordingGateway(Channel::Sms);
    $this->app->instance(GatewayManager::class, new GatewayManager([$gateway]));

    // At-least-once means the same message can arrive twice. Enqueue the
    // duplicate alongside the original, then drain once.
    $id = dispatchOne(Channel::Sms, NotificationType::Transactional, '+79991112233');
    SendNotification::dispatch($id)->onQueue('high');

    drainQueue();

    expect($gateway->callCount())->toBe(1) // the status guard collapsed the duplicate
        ->and(Notification::query()->findOrFail($id)->status)->toBe(NotificationStatus::Sent);
});
