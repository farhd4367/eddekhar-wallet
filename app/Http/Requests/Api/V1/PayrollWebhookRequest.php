<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\PayrollEventType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayrollWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event_id'     => ['required', 'string', 'max:255'],
            'event_type'   => ['required', Rule::enum(PayrollEventType::class)],
            'payload'      => ['required', 'array'],
            'scheduled_at' => ['nullable', 'date'],
        ];
    }
}
