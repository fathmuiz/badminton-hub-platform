<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('bookings')
            ->where('payment_scheme', 'dp')
            ->update(['payment_scheme' => 'lunas']);

        DB::table('bookings')
            ->where('payment_status', 'dp')
            ->update(['payment_status' => 'belum_bayar']);

    }

    public function down(): void
    {
        $legacyDpBookingIds = DB::table('payment_transactions')
            ->select('booking_id')
            ->where('purpose', 'dp');

        DB::table('bookings')
            ->whereIn('id', $legacyDpBookingIds)
            ->update(['payment_scheme' => 'dp']);

        DB::table('bookings')
            ->whereIn('id', $legacyDpBookingIds)
            ->where('paid_amount', '>', 0)
            ->where('remaining_amount', '>', 0)
            ->update(['payment_status' => 'dp']);
    }
};
