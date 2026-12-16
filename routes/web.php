<?php

use App\Http\Controllers\Admin\BackupController as AdminBackupController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\CourtController as AdminCourtController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Auth\PasswordResetOtpController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Customer\BookingController as CustomerBookingController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\HistoryController as CustomerHistoryController;
use App\Http\Controllers\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Public & Auth
Route::get('/', [LandingController::class, 'index'])->name('landing');

Route::middleware('guest')->group(function (): void {
    Route::get('/forgot-password', [PasswordResetOtpController::class, 'showForgotPasswordForm'])->name('forgot-password');
    Route::post('/forgot-password', [PasswordResetOtpController::class, 'sendOtp'])
        ->middleware('throttle:15,1')
        ->name('forgot-password.send');
    Route::get('/reset-password', [PasswordResetOtpController::class, 'showResetPasswordForm'])->name('reset-password');
    Route::post('/reset-password', [PasswordResetOtpController::class, 'resetPassword'])
        ->middleware('throttle:15,1')
        ->name('reset-password.update');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:20,1')
        ->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:15,1')
        ->name('register.post');
});

Route::post('/api/midtrans/webhook', MidtransWebhookController::class)->name('midtrans.webhook');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Authenticated Customer Routes
Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('customer.dashboard');
    Route::get('/booking', [CustomerBookingController::class, 'index'])->name('customer.booking');
    Route::post('/booking', [CustomerBookingController::class, 'store'])->name('customer.booking.store');
    Route::get('/payment/{bookingPublicId}', [CustomerPaymentController::class, 'show'])->name('customer.payment');
    Route::post('/payment/{bookingPublicId}/verify', [CustomerPaymentController::class, 'verify'])
        ->middleware('throttle:30,1')
        ->name('customer.payment.verify');
    Route::post('/payment/{bookingPublicId}/simulate-sandbox', [CustomerPaymentController::class, 'simulateSandbox'])
        ->middleware('throttle:30,1')
        ->name('customer.payment.simulate-sandbox');
    Route::post('/payment/{bookingPublicId}/regenerate', [CustomerPaymentController::class, 'regenerate'])->name('customer.payment.regenerate');

    Route::get('/history', [CustomerHistoryController::class, 'index'])->name('customer.history');
    Route::post('/history/{bookingPublicId}/cancel', [CustomerHistoryController::class, 'cancel'])->name('customer.history.cancel');
    Route::get('/history/{bookingPublicId}', [CustomerHistoryController::class, 'show'])->name('customer.history.detail');
    Route::get('/history/{bookingPublicId}/status', [CustomerHistoryController::class, 'status'])->name('customer.history.status');
    Route::get('/history/{bookingPublicId}/receipt', [CustomerHistoryController::class, 'receipt'])->name('customer.history.receipt');

    Route::get('/profile', [CustomerDashboardController::class, 'profile'])->name('customer.profile');

    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// Admin Panel
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard.page');

        Route::get('/courts', [AdminCourtController::class, 'index'])->name('courts');
        Route::post('/courts', [AdminCourtController::class, 'store'])->name('courts.store');
        Route::put('/courts/{court}', [AdminCourtController::class, 'update'])->name('courts.update');
        Route::patch('/courts/{court}/toggle', [AdminCourtController::class, 'toggle'])->name('courts.toggle');
        Route::delete('/courts/{court}', [AdminCourtController::class, 'destroy'])->name('courts.destroy');

        Route::get('/schedule', [AdminScheduleController::class, 'index'])->name('schedule');
        Route::post('/schedule/offline-booking', [AdminScheduleController::class, 'storeOffline'])->name('schedule.offline');

        Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings');
        Route::post('/bookings/{booking}/verify', [AdminBookingController::class, 'verify'])->name('bookings.verify');
        Route::get('/bookings/{booking}/receipt', [AdminBookingController::class, 'receipt'])->name('bookings.receipt');

        Route::post('/bookings/{booking}/complete', [AdminBookingController::class, 'complete'])->name('bookings.complete');
        Route::post('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');

        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers');
        Route::get('/reports/print', [AdminReportController::class, 'print'])->name('reports.print');
        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports');

        Route::get('/backup', [AdminBackupController::class, 'index'])->name('backup');
        Route::post('/backup/export', [AdminBackupController::class, 'export'])->name('backup.export');
        Route::post('/backup/restore', [AdminBackupController::class, 'restore'])->name('backup.restore');
        Route::get('/backup/{backup}/download', [AdminBackupController::class, 'download'])->name('backup.download');

        Route::get('/profile', [AdminDashboardController::class, 'profile'])->name('profile');
    });
