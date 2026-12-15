<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('courts')
            ->whereIn('name', ['Lapangan Merah', 'Lapangan Hijau', 'Lapangan Biru'])
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->update(['price_per_hour' => 55000]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('courts')
            ->whereIn('name', ['Lapangan Merah', 'Lapangan Hijau', 'Lapangan Biru'])
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->where('price_per_hour', 55000)
            ->update(['price_per_hour' => 80000]);
    }
};
