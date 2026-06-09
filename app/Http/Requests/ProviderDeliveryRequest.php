<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ProviderDeliveryRequest extends FormRequest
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
        return [
            'provider_message_id' => ['required', 'string'],
            'status' => ['required', Rule::in(['delivered', 'rejected'])],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
