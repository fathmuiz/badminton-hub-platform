<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->timestamp('hold_expires_at')->nullable()->index()->after('status');
        });

        DB::table('bookings')
            ->where('status', 'menunggu_pembayaran')
            ->whereNull('hold_expires_at')
            ->orderBy('id')
            ->get(['id', 'created_at'])
            ->each(function (object $booking): void {
                DB::table('bookings')
                    ->where('id', $booking->id)
                    ->update([
                        'hold_expires_at' => Carbon::parse($booking->created_at, config('app.timezone'))
                            ->addMinutes(15)
                            ->toDateTimeString(),
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn('hold_expires_at');
        });
    }
};
