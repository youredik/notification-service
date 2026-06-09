<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\RecordDeliveryReceipt;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProviderDeliveryRequest;
use App\Support\Problem;
use Illuminate\Http\JsonResponse;

final class ProviderWebhookController extends Controller
{
    /**
     * Inbound delivery receipt (DLR) from a provider: moves a notification
     * from sent to delivered or rejected.
     */
    public function store(ProviderDeliveryRequest $request, string $provider, RecordDeliveryReceipt $action): JsonResponse
    {
        /** @var array{provider_message_id: string, status: string, reason?: ?string} $data */
        $data = $request->validated();

        $applied = $action->handle($data['provider_message_id'], $data['status'], $data['reason'] ?? null);

        if (! $applied) {
            return Problem::response(
                404,
                'Receipt not applied',
                'No notification matched the provider_message_id, or the status transition is not allowed.',
            );
        }

        return response()->json(['status' => 'accepted']);
    }
}
