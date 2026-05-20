<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'reference_id'        => $this->reference_id,
            'from_wallet_id'      => $this->from_wallet_id,
            'to_wallet_id'        => $this->to_wallet_id,
            'amount'              => $this->amount,
            'currency'            => $this->currency,
            'status'              => $this->status->value,
            'description'         => $this->description,
            'metadata'            => $this->metadata,
            'from_transaction_id' => $this->from_transaction_id,
            'to_transaction_id'   => $this->to_transaction_id,
            'created_at'          => $this->created_at->toISOString(),
            'updated_at'          => $this->updated_at->toISOString(),
        ];
    }
}
