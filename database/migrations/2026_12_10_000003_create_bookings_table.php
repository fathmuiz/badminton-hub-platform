<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone', 30);
            $table->foreignId('court_id')->constrained()->restrictOnDelete();
            $table->string('court_name');
            $table->date('date')->index();
            $table->unsignedTinyInteger('start_hour');
            $table->unsignedTinyInteger('end_hour');
            $table->unsignedInteger('total_price');
            $table->unsignedInteger('paid_amount')->default(0);
            $table->unsignedInteger('remaining_amount')->default(0);
            $table->string('payment_scheme', 20)->default('lunas');
            $table->string('payment_status', 20)->default('belum_bayar')->index();
            $table->string('status', 30)->default('menunggu_pembayaran')->index();
            $table->string('booking_source', 20)->default('online');
            $table->string('payment_proof')->nullable();
            $table->string('payment_proof_label')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['court_id', 'date', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
