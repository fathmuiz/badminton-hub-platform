<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('bookings', 'hold_expires_at') && ! Schema::hasColumn('bookings', 'expires_at')) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->renameColumn('hold_expires_at', 'expires_at');
            });
        }

        if (! Schema::hasColumn('bookings', 'order_id')) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->string('order_id')->nullable()->unique();
            });
        }

        if (! Schema::hasColumn('bookings', 'snap_token')) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->string('snap_token')->nullable();
            });
        }

        if (! Schema::hasColumn('bookings', 'payment_type')) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->string('payment_type', 32)->nullable();
            });
        }

        if (! Schema::hasColumn('bookings', 'midtrans_transaction_id')) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->string('midtrans_transaction_id')->nullable();
            });
        }

        if (! Schema::hasColumn('bookings', 'paid_at')) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->timestamp('paid_at')->nullable();
            });
        }

        if (! Schema::hasColumn('bookings', 'expires_at')) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->timestamp('expires_at')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        foreach (['snap_token', 'payment_type', 'midtrans_transaction_id', 'paid_at'] as $column) {
            if (Schema::hasColumn('bookings', $column)) {
                Schema::table('bookings', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }

        if (Schema::hasColumn('bookings', 'order_id')) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->dropUnique(['order_id']);
                $table->dropColumn('order_id');
            });
        }

        if (Schema::hasColumn('bookings', 'expires_at') && ! Schema::hasColumn('bookings', 'hold_expires_at')) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->renameColumn('expires_at', 'hold_expires_at');
            });
        }
    }
};
