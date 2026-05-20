<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankWithdrawalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'wallet_id'            => $this->wallet_id,
            'reference_id'         => $this->reference_id,
            'bank_reference'       => $this->bank_reference,
            'amount'               => $this->amount,
            'currency'             => $this->currency,
            'status'               => $this->status->value,
            'bank_account_details' => $this->bank_account_details,
            'failure_reason'       => $this->failure_reason,
            'attempts'             => $this->attempts,
            'reserved_at'          => $this->reserved_at?->toISOString(),
            'submitted_at'         => $this->submitted_at?->toISOString(),
            'completed_at'         => $this->completed_at?->toISOString(),
            'failed_at'            => $this->failed_at?->toISOString(),
            'created_at'           => $this->created_at->toISOString(),
            'updated_at'           => $this->updated_at->toISOString(),
        ];
    }
}
