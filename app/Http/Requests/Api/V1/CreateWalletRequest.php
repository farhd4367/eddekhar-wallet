<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\WalletType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateWalletRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type'     => ['required', Rule::enum(WalletType::class)],
            'currency' => ['required', 'string', 'size:3'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
