<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class TransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_wallet_id'  => ['required', 'uuid'],
            'to_wallet_id'    => ['required', 'uuid', 'different:from_wallet_id'],
            'amount'          => ['required', 'numeric', 'min:0.01', 'max:9999999999999999.99'],
            'currency'        => ['nullable', 'string', 'size:3'],
            'description'     => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['nullable', 'string', 'max:255'],
            'metadata'        => ['nullable', 'array'],
        ];
    }
}
