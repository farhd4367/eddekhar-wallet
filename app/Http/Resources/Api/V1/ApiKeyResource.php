<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiKeyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->uuid,
            'name'        => $this->name,
            'description' => $this->description,
            'key_id'      => $this->key_id,
            'permissions' => $this->permissions ?? ['*'],
            'is_active'   => $this->is_active,
            'last_used_at' => $this->last_used_at?->toISOString(),
            'expires_at'  => $this->expires_at?->toISOString(),
            'created_at'  => $this->created_at->toISOString(),
        ];
    }
}
