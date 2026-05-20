<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    protected $fillable = [
        'uuid',
        'name',
        'key_id',
        'secret_hash',
        'permissions',
        'is_active',
        'description',
        'last_used_at',
        'expires_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'permissions'  => 'array',
            'is_active'    => 'boolean',
            'last_used_at' => 'datetime',
            'expires_at'   => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ApiKey $apiKey) {
            if (empty($apiKey->uuid)) {
                $apiKey->uuid = (string) Str::uuid();
            }
        });
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return $this->is_active && !$this->isExpired();
    }

    public function hasPermission(string $permission): bool
    {
        if (empty($this->permissions)) {
            return true; // No restrictions = all permissions
        }

        return in_array($permission, $this->permissions, true)
            || in_array('*', $this->permissions, true);
    }
}
