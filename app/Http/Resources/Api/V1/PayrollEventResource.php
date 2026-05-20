<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PayrollEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'event_id'       => $this->event_id,
            'event_type'     => $this->event_type->value,
            'employee_id'    => $this->employee_id,
            'status'         => $this->status->value,
            'failure_reason' => $this->failure_reason,
            'attempts'       => $this->attempts,
            'max_attempts'   => $this->max_attempts,
            'scheduled_at'   => $this->scheduled_at?->toISOString(),
            'processed_at'   => $this->processed_at?->toISOString(),
            'created_at'     => $this->created_at->toISOString(),
        ];
    }
}
