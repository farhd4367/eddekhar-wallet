<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'employee_id'       => $this->employee_id,
            'type'              => $this->type->value,
            'type_label'        => $this->type->label(),
            'currency'          => $this->currency,
            'balance'           => $this->balance,
            'reserved_balance'  => $this->reserved_balance,
            'available_balance' => $this->available_balance,
            'status'            => $this->status->value,
            'metadata'          => $this->metadata,
            'created_at'        => $this->created_at->toISOString(),
            'updated_at'        => $this->updated_at->toISOString(),
        ];
    }
}
