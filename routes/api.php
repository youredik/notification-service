<?php

declare(strict_types=1);

use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProviderWebhookController;
use App\Http\Controllers\Api\SubscriberNotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::middleware('service.auth')->group(function (): void {
        // Launch a mass dispatch (idempotent via the Idempotency-Key header).
        Route::post('notifications', [NotificationController::class, 'store'])
            ->middleware('idempotency');

        // A single notification with its full status history.
        Route::get('notifications/{notification}', [NotificationController::class, 'show']);

        // History + current status of every notification for one subscriber.
        Route::get('subscribers/{recipient}/notifications', [SubscriberNotificationController::class, 'index']);
    });

    // Provider delivery receipts authenticate via HMAC signature, not the
    // service bearer token.
    Route::post('webhooks/{provider}/delivery', [ProviderWebhookController::class, 'store'])
        ->middleware('webhook.signature');
});
