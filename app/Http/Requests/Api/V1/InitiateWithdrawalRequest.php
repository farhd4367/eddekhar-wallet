<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class InitiateWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount'                        => ['required', 'numeric', 'min:0.01'],
            'currency'                      => ['nullable', 'string', 'size:3'],
            'bank_account_details'          => ['required', 'array'],
            'bank_account_details.iban'     => ['required', 'string', 'max:34'],
            'bank_account_details.name'     => ['required', 'string', 'max:255'],
            'bank_account_details.bank_code' => ['required', 'string', 'max:50'],
            'idempotency_key'               => ['nullable', 'string', 'max:255'],
            'metadata'                      => ['nullable', 'array'],
        ];
    }
}
