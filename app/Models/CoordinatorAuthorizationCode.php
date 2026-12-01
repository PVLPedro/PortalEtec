<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'code',
    'created_by',
    'used_by',
    'used_at',
    'expires_at',
])]
class CoordinatorAuthorizationCode extends Model
{
    public const int LENGTH = 6;

    public const int WEEKLY_LIMIT = 10;

    public const int EXPIRATION_HOURS = 48;

    public const string ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function usedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'used_by');
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isAvailable(): bool
    {
        return ! $this->isUsed() && ! $this->isExpired();
    }
}
