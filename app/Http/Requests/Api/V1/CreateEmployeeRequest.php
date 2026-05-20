<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\EmployeeStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name'  => ['required', 'string', 'max:100'],
            'last_name'   => ['required', 'string', 'max:100'],
            'email'       => ['required', 'email', 'max:255'],
            'phone'       => ['nullable', 'string', 'max:30'],
            'department'  => ['nullable', 'string', 'max:100'],
            'position'    => ['nullable', 'string', 'max:100'],
            'base_salary' => ['required', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'currency'    => ['nullable', 'string', 'size:3'],
            'status'      => ['nullable', Rule::enum(EmployeeStatus::class)],
            'hired_at'    => ['nullable', 'date'],
            'metadata'    => ['nullable', 'array'],
        ];
    }
}
