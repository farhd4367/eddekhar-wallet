<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class BankCallbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bank_reference' => ['required', 'string', 'max:255'],
            'status'         => ['required', 'in:success,failure'],
            'failure_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
