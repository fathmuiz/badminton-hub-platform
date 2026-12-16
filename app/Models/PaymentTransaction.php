<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booking_id',
    'channel',
    'purpose',
    'amount',
    'status',
    'provider',
    'provider_order_id',
    'provider_transaction_id',
    'qris_payload',
    'expires_at',
    'paid_at',
    'verified_by',
    'verified_at',
    'notes',
])]
class PaymentTransaction extends Model
{
    public const SETTLED_STATUSES = ['paid', 'settlement'];

    protected $hidden = ['proof_path'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
