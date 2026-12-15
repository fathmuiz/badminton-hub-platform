<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SharesGorViewData;
use App\Models\Court;
use Illuminate\View\View;

class LandingController extends Controller
{
    use SharesGorViewData;

    public function index(): View
    {
        $data = $this->baseViewData();
        $data['courts'] = Court::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (Court $c): array => $c->toFrontendArray())
            ->all();

        return view('pages.landing', $data);
    }
}
