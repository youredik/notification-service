<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\DispatchNotifications;
use App\Http\Controllers\Controller;
use App\Http\Requests\DispatchNotificationsRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;

final class NotificationController extends Controller
{
    /**
     * Launch a mass dispatch. Returns immediately (202) — the actual
     * sending happens asynchronously in the worker.
     */
    public function store(DispatchNotificationsRequest $request, DispatchNotifications $action): JsonResponse
    {
        $batch = $action->handle($request->toInput());

        return response()->json([
            'batch_id' => $batch->getKey(),
            'channel' => $batch->channel->value,
            'type' => $batch->type->value,
            'accepted' => $batch->total,
            'status' => 'queued',
        ], 202);
    }

    /**
     * A single notification with its full status history.
     */
    public function show(string $notification): NotificationResource
    {
        $model = Notification::query()
            ->with(['statusEvents' => static fn ($query) => $query->orderBy('id')])
            ->findOrFail($notification);

        return new NotificationResource($model);
    }
}
