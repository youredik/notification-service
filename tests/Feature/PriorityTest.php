<?php

declare(strict_types=1);

use App\Enums\Channel;
use App\Enums\NotificationType;
use App\Gateways\GatewayManager;
use Tests\Support\RecordingGateway;

it('processes transactional traffic ahead of marketing traffic', function (): void {
    $gateway = new RecordingGateway(Channel::Sms);
    $this->app->instance(GatewayManager::class, new GatewayManager([$gateway]));

    // Enqueue marketing first, then transactional — order of arrival is the
    // opposite of the order we expect them processed.
    dispatchOne(Channel::Sms, NotificationType::Marketing, '+70000000001');
    dispatchOne(Channel::Sms, NotificationType::Transactional, '+70000000002');

    drainQueue();

    // The worker drains "high" before "default", so the transactional
    // message overtakes the marketing one.
    expect($gateway->calls)->toHaveCount(2)
        ->and($gateway->calls[0]['recipient'])->toBe('+70000000002')
        ->and($gateway->calls[1]['recipient'])->toBe('+70000000001');
});
