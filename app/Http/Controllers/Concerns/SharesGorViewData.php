<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\GorService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

trait SharesGorViewData
{
    /**
     * @return array<string, mixed>
     */
    protected function baseViewData(): array
    {
        $user = Auth::user();
        $pendingVerificationCount = $user && $user->isStaff()
            ? Booking::query()->where('status', BookingStatus::MenungguVerifikasi->value)->count()
            : 0;

        return [
            'gor' => GorService::gorInfo(),
            'bank' => GorService::bankInfo(),
            'timeSlots' => GorService::timeSlots(),
            'currentUser' => $user ? $user->toFrontendArray() : null,
            'pendingVerificationCount' => $pendingVerificationCount,
            'todayDate' => Carbon::now('Asia/Jakarta')->format('Y-m-d'),
        ];
    }
}
