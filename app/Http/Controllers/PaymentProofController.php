<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentProofController extends Controller
{
    public function show(Request $request, Booking $booking, string $ext): StreamedResponse|BinaryFileResponse
    {
        $user = $request->user();

        if (! $user || ($booking->user_id !== $user->id && ! $user->isStaff())) {
            abort(403);
        }

        $relativePath = "payment-proofs/booking-{$booking->id}.{$ext}";

        if (! Storage::disk('local')->exists($relativePath)) {
            abort(404);
        }

        return Storage::disk('local')->response($relativePath);
    }
}
