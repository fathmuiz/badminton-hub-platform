<?php

namespace App\Models;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentScheme;
use App\Enums\PaymentStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'code',
    'user_id',
    'customer_name',
    'customer_email',
    'customer_phone',
    'court_id',
    'court_name',
    'date',
    'start_hour',
    'end_hour',
    'total_price',
    'paid_amount',
    'remaining_amount',
    'payment_scheme',
    'payment_status',
    'status',
    'order_id',
    'snap_token',
    'payment_type',
    'midtrans_transaction_id',
    'paid_at',
    'expires_at',
    'booking_source',
    'admin_notes',
    'verified_by',
    'verified_at',
])]
class Booking extends Model
{
    public const COMPLETION_GRACE_MINUTES = 15;

    public const PAYMENT_HOLD_GRACE_MINUTES = 2;

    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            $booking->public_id ??= (string) Str::uuid();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'start_hour' => 'integer',
            'end_hour' => 'integer',
            'total_price' => 'integer',
            'paid_amount' => 'integer',
            'remaining_amount' => 'integer',
            'payment_scheme' => PaymentScheme::class,
            'payment_status' => PaymentStatus::class,
            'status' => BookingStatus::class,
            'booking_source' => BookingSource::class,
            'verified_at' => 'datetime',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Court, $this>
     */
    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return HasMany<PaymentTransaction, $this>
     */
    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function locksSlot(): bool
    {
        if (! ($this->status instanceof BookingStatus) || ! $this->status->locksSlot()) {
            return false;
        }

        if ($this->status !== BookingStatus::MenungguPembayaran) {
            return true;
        }

        return ! $this->expires_at
            || $this->expires_at->copy()
                ->addMinutes(self::PAYMENT_HOLD_GRACE_MINUTES)
                ->gte(now('Asia/Jakarta'));
    }

    public function isOverdueUnpaid(): bool
    {
        if (
            $this->payment_status === PaymentStatus::Lunas
            || in_array($this->status, [BookingStatus::Selesai, BookingStatus::Dibatalkan], true)
        ) {
            return false;
        }

        $endAt = Carbon::parse($this->date->format('Y-m-d'), 'Asia/Jakarta')
            ->setTime((int) $this->end_hour, 0)
            ->addMinutes(self::COMPLETION_GRACE_MINUTES);

        return $endAt->lte(now('Asia/Jakarta'));
    }

    /**
     * Transform booking model for Blade & Alpine frontend consumption.
     *
     * @return array{
     *     id: int,
     *     publicId: string,
     *     code: string,
     *     customerId: int|null,
     *     customerName: string,
     *     customerEmail: string,
     *     customerPhone: string,
     *     courtId: int,
     *     courtName: string,
     *     date: string,
     *     startHour: int,
     *     endHour: int,
     *     totalPrice: int,
     *     paidAmount: int,
     *     remainingAmount: int,
     *     paymentScheme: string,
     *     paymentStatus: string,
     *     status: string,
     *     holdExpiresAt: string|null,
     *     locksSlot: bool,
     *     bookingSource: string,
     *     createdAt: string,
     *     adminNotes: string|null,
     *     isOverdueUnpaid: bool
     * }
     */
    public function toFrontendArray(): array
    {
        $scheme = $this->payment_scheme instanceof PaymentScheme ? $this->payment_scheme->value : (string) $this->payment_scheme;
        $payStatus = $this->payment_status instanceof PaymentStatus ? $this->payment_status->value : (string) $this->payment_status;
        $status = $this->status instanceof BookingStatus ? $this->status->value : (string) $this->status;
        $source = $this->booking_source instanceof BookingSource ? $this->booking_source->value : (string) $this->booking_source;

        return [
            'id' => $this->id,
            'publicId' => (string) $this->public_id,
            'code' => $this->code,
            'customerId' => $this->user_id,
            'customerName' => $this->customer_name,
            'customerEmail' => $this->customer_email ?? '-',
            'customerPhone' => $this->customer_phone,
            'courtId' => $this->court_id,
            'courtName' => $this->court_name,
            'date' => $this->date ? $this->date->format('Y-m-d') : (string) $this->getRawOriginal('date'),
            'startHour' => (int) $this->start_hour,
            'endHour' => (int) $this->end_hour,
            'totalPrice' => (int) $this->total_price,
            'paidAmount' => (int) $this->paid_amount,
            'remainingAmount' => (int) $this->remaining_amount,
            'paymentScheme' => $scheme,
            'paymentStatus' => $payStatus,
            'status' => $status,
            'holdExpiresAt' => $this->expires_at?->toIso8601String(),
            'locksSlot' => $this->locksSlot(),
            'bookingSource' => $source,
            'createdAt' => $this->created_at ? $this->created_at->toIso8601String() : now('Asia/Jakarta')->toIso8601String(),
            'adminNotes' => $this->admin_notes,
            'isOverdueUnpaid' => $this->isOverdueUnpaid(),
        ];
    }
}
