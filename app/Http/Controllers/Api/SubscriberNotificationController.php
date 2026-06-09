<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\Channel;
use App\Enums\NotificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class SubscriberNotificationController extends Controller
{
    /**
     * History and current status of every notification for one subscriber.
     */
    public function index(Request $request, string $recipient): AnonymousResourceCollection
    {
        $query = Notification::query()
            ->where('recipient', $recipient)
            ->latest('created_at');

        if (($status = $request->query('status')) !== null && NotificationStatus::tryFrom((string) $status) !== null) {
            $query->where('status', $status);
        }

        if (($channel = $request->query('channel')) !== null && Channel::tryFrom((string) $channel) !== null) {
            $query->where('channel', $channel);
        }

        $perPage = min(max($request->integer('limit', 25), 1), 100);

        return NotificationResource::collection($query->cursorPaginate($perPage));
    }
}
