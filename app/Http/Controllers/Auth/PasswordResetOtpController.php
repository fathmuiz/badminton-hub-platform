<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class PasswordResetOtpController extends Controller
{
    private const OTP_TTL_MINUTES = 5;

    private const RESEND_INTERVAL_SECONDS = 60;

    private const MAX_OTP_ATTEMPTS = 5;

    private const OTP_ATTEMPT_DECAY_SECONDS = 300;

    public function showForgotPasswordForm(): Response
    {
        return response()
            ->view('pages.forgot-password')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $requestStartedAt = microtime(true);
        $databaseStartedAt = $requestStartedAt;
        $email = strtolower(trim((string) $request->input('email', '')));
        $request->merge(['email' => $email]);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', 'regex:/^[a-zA-Z0-9._%+-]+@gmail\.com$/', 'exists:users,email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.regex' => 'Gunakan alamat email @gmail.com.',
            'email.exists' => 'Email tersebut belum terdaftar.',
        ]);

        $now = CarbonImmutable::now('Asia/Jakarta');
        $record = DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->first();

        if ($record?->created_at !== null) {
            $availableAt = CarbonImmutable::parse($record->created_at, 'Asia/Jakarta')
                ->addSeconds(self::RESEND_INTERVAL_SECONDS);

            if ($availableAt->isAfter($now)) {
                $remainingSeconds = max(1, $now->diffInSeconds($availableAt));

                Log::info('OTP mail timing', [
                    'database_otp_ms' => round((microtime(true) - $databaseStartedAt) * 1000, 2),
                    'mail_send_ms' => 0,
                    'total_ms' => round((microtime(true) - $requestStartedAt) * 1000, 2),
                    'status' => 'rate_limited',
                ]);

                return back()
                    ->withInput(['email' => $validated['email']])
                    ->withErrors([
                        'email' => "Kode OTP baru dapat diminta kembali dalam {$remainingSeconds} detik.",
                    ]);
            }
        }

        $otp = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $validated['email']],
            [
                'token' => Hash::make($otp),
                'created_at' => $now,
            ],
        );
        RateLimiter::clear($this->otpAttemptKey($validated['email']));

        $databaseDurationMs = round((microtime(true) - $databaseStartedAt) * 1000, 2);
        $mailStartedAt = microtime(true);

        try {
            Mail::to($validated['email'])->send(new PasswordResetOtpMail($otp));
        } catch (Throwable $exception) {
            $mailDurationMs = round((microtime(true) - $mailStartedAt) * 1000, 2);

            DB::table('password_reset_tokens')
                ->where('email', $validated['email'])
                ->delete();

            Log::info('OTP mail timing', [
                'database_otp_ms' => $databaseDurationMs,
                'mail_send_ms' => $mailDurationMs,
                'total_ms' => round((microtime(true) - $requestStartedAt) * 1000, 2),
                'status' => 'failed',
            ]);

            Log::error('Gagal mengirim email OTP reset password.', [
                'mailer' => config('mail.default'),
                'host' => config('mail.mailers.smtp.host'),
                'exception' => $exception,
            ]);

            return back()
                ->withInput(['email' => $validated['email']])
                ->withErrors(['email' => 'Email OTP gagal dikirim. Silakan coba kembali nanti.']);
        }

        Log::info('OTP mail timing', [
            'database_otp_ms' => $databaseDurationMs,
            'mail_send_ms' => round((microtime(true) - $mailStartedAt) * 1000, 2),
            'total_ms' => round((microtime(true) - $requestStartedAt) * 1000, 2),
            'status' => 'sent',
        ]);

        $request->session()->put('password_reset_email', $validated['email']);

        return redirect()
            ->route('reset-password')
            ->with('status', 'Kode OTP telah dikirim ke email Anda. Kode berlaku selama 5 menit.');
    }

    public function showResetPasswordForm(Request $request): Response|RedirectResponse
    {
        $email = $request->session()->get('password_reset_email');

        if (! is_string($email) || $email === '') {
            return redirect()
                ->route('forgot-password')
                ->with('status', 'Masukkan email Anda untuk meminta kode OTP reset password.');
        }

        $remainingSeconds = 0;
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if ($record?->created_at !== null) {
            $availableAt = CarbonImmutable::parse($record->created_at, 'Asia/Jakarta')
                ->addSeconds(self::RESEND_INTERVAL_SECONDS);
            $remainingSeconds = max(
                0,
                $availableAt->getTimestamp() - CarbonImmutable::now('Asia/Jakarta')->getTimestamp(),
            );
        }

        return response()
            ->view('pages.reset-password', [
                'email' => $email,
                'remainingSeconds' => $remainingSeconds,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        $request->merge(['email' => $email]);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', 'regex:/^[a-zA-Z0-9._%+-]+@gmail\.com$/', 'exists:users,email'],
            'otp' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.regex' => 'Gunakan alamat email @gmail.com.',
            'email.exists' => 'Email tersebut belum terdaftar.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 digit angka.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if ($request->session()->get('password_reset_email') !== $validated['email']) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email tidak sesuai dengan permintaan kode OTP. Silakan minta kode baru.']);
        }

        $attemptKey = $this->otpAttemptKey($validated['email']);
        $result = DB::transaction(function () use ($validated, $attemptKey): string {
            $record = DB::table('password_reset_tokens')
                ->where('email', $validated['email'])
                ->lockForUpdate()
                ->first();

            if ($record === null) {
                return 'not_found';
            }

            if ($record->created_at === null) {
                return 'expired';
            }

            $createdAt = CarbonImmutable::parse($record->created_at, 'Asia/Jakarta');

            if ($createdAt->addMinutes(self::OTP_TTL_MINUTES)->isBefore(CarbonImmutable::now('Asia/Jakarta'))) {
                return 'expired';
            }

            if (RateLimiter::tooManyAttempts($attemptKey, self::MAX_OTP_ATTEMPTS)) {
                DB::table('password_reset_tokens')
                    ->where('email', $validated['email'])
                    ->delete();

                return 'locked';
            }

            if (! Hash::check($validated['otp'], $record->token)) {
                RateLimiter::hit($attemptKey, self::OTP_ATTEMPT_DECAY_SECONDS);

                if (RateLimiter::tooManyAttempts($attemptKey, self::MAX_OTP_ATTEMPTS)) {
                    DB::table('password_reset_tokens')
                        ->where('email', $validated['email'])
                        ->delete();

                    return 'locked';
                }

                return 'wrong';
            }

            $user = User::query()
                ->where('email', $validated['email'])
                ->lockForUpdate()
                ->first();

            if ($user === null) {
                return 'user_not_found';
            }

            $user->forceFill(['password' => Hash::make($validated['password'])])->save();

            DB::table('password_reset_tokens')
                ->where('email', $validated['email'])
                ->delete();

            return 'success';
        });

        if (in_array($result, ['locked', 'success'], true)) {
            RateLimiter::clear($attemptKey);
        }

        if ($result !== 'success') {
            $errors = match ($result) {
                'not_found' => ['otp' => 'Kode OTP tidak ditemukan. Silakan kirim ulang OTP.'],
                'expired' => ['otp' => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang OTP.'],
                'wrong' => ['otp' => 'Kode OTP salah. Periksa kembali kode yang dikirim ke email Anda.'],
                'locked' => ['otp' => 'Terlalu banyak percobaan OTP yang salah. Kode OTP telah dibatalkan, silakan minta kode baru.'],
                default => ['email' => 'Akun tidak ditemukan. Silakan minta kode OTP baru.'],
            };

            return back()
                ->withInput($request->only('email'))
                ->withErrors($errors);
        }

        $request->session()->forget('password_reset_email');

        return redirect()
            ->route('login')
            ->with('status', 'Password berhasil diperbarui. Silakan masuk dengan password baru Anda.');
    }

    private function otpAttemptKey(string $email): string
    {
        return 'password-reset-otp-attempts:'.sha1(strtolower(trim($email)));
    }
}
