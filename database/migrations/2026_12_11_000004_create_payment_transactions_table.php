<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 32);
            $table->string('purpose', 24);
            $table->unsignedInteger('amount');
            $table->string('status', 32)->index();
            $table->string('provider')->nullable();
            $table->string('provider_order_id')->nullable()->unique();
            $table->string('provider_transaction_id')->nullable();
            $table->text('qris_payload')->nullable();
            $table->string('proof_path')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable()->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
        });

        DB::table('bookings')
            ->where('paid_amount', '>', 0)
            ->orderBy('id')
            ->get([
                'id',
                'booking_source',
                'payment_scheme',
                'payment_status',
                'status',
                'total_price',
                'paid_amount',
                'payment_proof',
                'verified_by',
                'verified_at',
                'admin_notes',
                'created_at',
                'updated_at',
            ])
            ->each(function (object $booking): void {
                $amount = (int) $booking->paid_amount;
                $isAwaitingVerification = $booking->status === 'menunggu_verifikasi';
                $notes = strtolower((string) $booking->admin_notes);
                $isRejected = $booking->status === 'dibatalkan' && str_contains($notes, 'ditolak');
                $isConfirmed = in_array($booking->status, ['dikonfirmasi', 'selesai'], true);
                $isOfflineCashPayment = $booking->booking_source === 'offline'
                    && $booking->status !== 'menunggu_pembayaran';
                $isPaidNoShow = $booking->status === 'dibatalkan' && str_contains($notes, 'no-show');

                if (! $isAwaitingVerification && ! $isConfirmed && ! $isOfflineCashPayment && ! $isPaidNoShow && ! $isRejected) {
                    return;
                }

                $status = $isAwaitingVerification
                    ? 'waiting_verification'
                    : ($isRejected ? 'rejected' : 'paid');
                $purpose = 'full';
                $verifiedAt = $booking->verified_at;

                DB::table('payment_transactions')->insert([
                    'booking_id' => $booking->id,
                    'channel' => $booking->booking_source === 'offline' ? 'cash' : 'manual_transfer',
                    'purpose' => $purpose,
                    'amount' => $amount,
                    'status' => $status,
                    'provider' => 'manual',
                    'proof_path' => $booking->payment_proof,
                    'paid_at' => $status === 'paid' ? ($verifiedAt ?? $booking->updated_at ?? $booking->created_at) : null,
                    'verified_by' => $status === 'paid' || $isRejected ? $booking->verified_by : null,
                    'verified_at' => $status === 'paid' || $isRejected ? $verifiedAt : null,
                    'notes' => 'Migrasi transaksi lama dari bookings.paid_amount.',
                    'created_at' => $booking->created_at,
                    'updated_at' => $booking->updated_at,
                ]);

                if ($isAwaitingVerification || $isRejected) {
                    DB::table('bookings')
                        ->where('id', $booking->id)
                        ->update([
                            'paid_amount' => 0,
                            'remaining_amount' => (int) $booking->total_price,
                            'payment_status' => 'belum_bayar',
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
