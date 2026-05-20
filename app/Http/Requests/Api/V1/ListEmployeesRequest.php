<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\EmployeeStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListEmployeesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'         => ['nullable', Rule::enum(EmployeeStatus::class)],
            'department'     => ['nullable', 'string', 'max:100'],
            'search'         => ['nullable', 'string', 'max:100'],
            'sort_by'        => ['nullable', Rule::in(['created_at', 'first_name', 'last_name', 'employee_code'])],
            'sort_direction' => ['nullable', 'in:asc,desc'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
