<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'employee_code' => $this->employee_code,
            'first_name'    => $this->first_name,
            'last_name'     => $this->last_name,
            'full_name'     => $this->full_name,
            'email'         => $this->email,
            'phone'         => $this->phone,
            'department'    => $this->department,
            'position'      => $this->position,
            'status'        => $this->status->value,
            'base_salary'   => $this->base_salary,
            'currency'      => $this->currency,
            'metadata'      => $this->metadata,
            'hired_at'      => $this->hired_at?->toISOString(),
            'created_at'    => $this->created_at->toISOString(),
            'updated_at'    => $this->updated_at->toISOString(),
            'wallets'       => WalletResource::collection($this->whenLoaded('wallets')),
        ];
    }
}
