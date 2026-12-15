<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Concerns\SharesGorViewData;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use Illuminate\View\View;

class CustomerController extends Controller
{
    use SharesGorViewData;

    public function index(): View
    {
        $data = $this->baseViewData();

        $data['customers'] = User::query()
            ->where('role', UserRole::Customer->value)
            ->withCount('bookings')
            ->orderBy('name')
            ->get()
            ->map(fn (User $u): array => $u->toFrontendArray($u->bookings_count))
            ->all();

        $data['bookings'] = Booking::query()
            ->get()
            ->map(fn (Booking $b): array => $b->toFrontendArray())
            ->all();

        return view('pages.admin.customers', $data);
    }
}
