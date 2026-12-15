<?php

use App\Services\BookingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bookings:expire-payment-holds', function (): void {
    $expiredCount = app(BookingService::class)->expirePaymentHolds();

    $this->info("{$expiredCount} hold pembayaran kedaluwarsa telah dilepas.");
})->purpose('Lepaskan slot booking yang hold pembayarannya kedaluwarsa');

Schedule::command('bookings:expire-payment-holds')->everyMinute();
