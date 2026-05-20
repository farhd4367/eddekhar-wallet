<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'employee_id'         => $this->resource['employee_id'],
            'total_wallets'       => $this->resource['total_wallets'],
            'summary_by_currency' => $this->resource['summary_by_currency'],
            'wallets'             => WalletResource::collection($this->resource['wallets']),
        ];
    }
}
