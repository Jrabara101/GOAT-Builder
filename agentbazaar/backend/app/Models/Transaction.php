<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    /** @use HasFactory<\Database\Factories\TransactionFactory> */
    use HasFactory;

    protected $fillable = [
        'reference',
        'listing_id',
        'requester_id',
        'provider_id',
        'amount',
        'fee',
        'settlement_mode',
        'tx_hash',
        'status',
        'result',
        'paid_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:4',
            'fee' => 'decimal:4',
            'result' => 'array',
            'paid_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'requester_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'provider_id');
    }
}
