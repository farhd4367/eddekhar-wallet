<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                     => $this->id,
            'wallet_id'              => $this->wallet_id,
            'reference_id'           => $this->reference_id,
            'type'                   => $this->type->value,
            'type_label'             => $this->type->label(),
            'is_credit'              => $this->type->isCredit(),
            'amount'                 => $this->amount,
            'balance_before'         => $this->balance_before,
            'balance_after'          => $this->balance_after,
            'currency'               => $this->currency,
            'description'            => $this->description,
            'metadata'               => $this->metadata,
            'status'                 => $this->status->value,
            'related_transaction_id' => $this->related_transaction_id,
            'created_at'             => $this->created_at->toISOString(),
        ];
    }
}
