<?php

use App\Http\Controllers\FrontendPreviewController;
use Illuminate\Support\Facades\Route;

// Public & Auth
Route::get('/', [FrontendPreviewController::class, 'landing'])->name('landing');
Route::get('/login', [FrontendPreviewController::class, 'login'])->name('login');
Route::post('/login', [FrontendPreviewController::class, 'postLogin'])->name('login.post');
Route::get('/register', [FrontendPreviewController::class, 'register'])->name('register');
Route::post('/register', [FrontendPreviewController::class, 'postRegister'])->name('register.post');
Route::get('/switch-role/{role}', [FrontendPreviewController::class, 'switchRole'])->name('switch.role');
Route::post('/logout', [FrontendPreviewController::class, 'logout'])->name('logout');
Route::get('/logout', [FrontendPreviewController::class, 'logout']);

// Customer Routes
Route::get('/dashboard', [FrontendPreviewController::class, 'customerDashboard'])->name('customer.dashboard');
Route::get('/booking', [FrontendPreviewController::class, 'booking'])->name('customer.booking');
Route::post('/booking', [FrontendPreviewController::class, 'postBooking'])->name('customer.booking.store');
Route::get('/payment/{bookingId}', [FrontendPreviewController::class, 'payment'])->name('customer.payment');
Route::post('/payment/{bookingId}', [FrontendPreviewController::class, 'postPayment'])->name('customer.payment.store');
Route::get('/history', [FrontendPreviewController::class, 'history'])->name('customer.history');
Route::post('/history/{bookingId}/cancel', [FrontendPreviewController::class, 'cancelBooking'])->name('customer.history.cancel');
Route::get('/history/{bookingId}', [FrontendPreviewController::class, 'bookingDetail'])->name('customer.history.detail');
Route::get('/profile', [FrontendPreviewController::class, 'customerProfile'])->name('customer.profile');

// Admin & Owner Unified Panel
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [FrontendPreviewController::class, 'adminDashboard'])->name('dashboard');
    Route::get('/courts', [FrontendPreviewController::class, 'adminCourts'])->name('courts');
    Route::get('/schedule', [FrontendPreviewController::class, 'adminSchedule'])->name('schedule');
    Route::get('/bookings', [FrontendPreviewController::class, 'adminBookings'])->name('bookings');
    Route::get('/customers', [FrontendPreviewController::class, 'adminCustomers'])->name('customers');
    Route::get('/reports', [FrontendPreviewController::class, 'adminReports'])->name('reports');
    Route::get('/backup', [FrontendPreviewController::class, 'adminBackup'])->name('backup');
    Route::get('/profile', [FrontendPreviewController::class, 'adminProfile'])->name('profile');
});
