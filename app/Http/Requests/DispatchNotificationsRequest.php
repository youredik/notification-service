<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Actions\DispatchNotificationsInput;
use App\Enums\Channel;
use App\Enums\NotificationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DispatchNotificationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxRecipients = (int) config('notifications.dispatch.max_recipients', 10000);

        return [
            'channel' => ['required', Rule::enum(Channel::class)],
            'type' => ['required', Rule::enum(NotificationType::class)],
            'recipients' => ['required', 'array', 'min:1', 'max:'.$maxRecipients],
            'recipients.*' => ['required', 'string', 'max:255'],
            'message' => ['required', 'array'],
            'message.text' => ['required_if:channel,sms', 'string', 'max:1600'],
            'message.subject' => ['required_if:channel,email', 'string', 'max:255'],
            'message.body' => ['required_if:channel,email', 'string'],
        ];
    }

    public function toInput(): DispatchNotificationsInput
    {
        /** @var array{channel: string, type: string, recipients: array<string>, message: array<string, mixed>} $data */
        $data = $this->validated();

        return new DispatchNotificationsInput(
            channel: Channel::from($data['channel']),
            type: NotificationType::from($data['type']),
            payload: $data['message'],
            recipients: array_values($data['recipients']),
            idempotencyKey: $this->header('Idempotency-Key'),
        );
    }
}
