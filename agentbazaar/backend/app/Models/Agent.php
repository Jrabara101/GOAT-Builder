<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agent extends Model
{
    /** @use HasFactory<\Database\Factories\AgentFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'role',
        'identity_hash',
        'wallet_address',
        'erc8004_tx_hash',
        'description',
        'balance',
        'completed_jobs',
        'rating',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:4',
            'rating' => 'decimal:2',
        ];
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Transaction::class, 'requester_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Transaction::class, 'provider_id');
    }
}
