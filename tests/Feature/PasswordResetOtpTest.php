<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_forms_and_email_template_render(): void
    {
        $this->get(route('forgot-password'))
            ->assertOk()
            ->assertSee('Kirim Kode OTP');

        $this->withSession(['password_reset_email' => 'pemilik.akun@gmail.com'])
            ->get(route('reset-password'))
            ->assertOk()
            ->assertSee('Kode OTP 6 Digit')
            ->assertSee('Kirim Ulang OTP');

        $html = (new PasswordResetOtpMail('123456'))->render();

        $this->assertStringContainsString('123456', $html);
        $this->assertStringContainsString('5 menit', $html);
        $this->assertStringContainsString('jangan bagikan kode OTP', $html);
    }

    public function test_registered_gmail_user_receives_a_six_digit_otp(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-13 10:00:00', 'Asia/Jakarta'));
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'pemilik.akun@gmail.com',
        ]);

        $this->post(route('forgot-password.send'), [
            'email' => $user->email,
        ])
            ->assertRedirect(route('reset-password'))
            ->assertSessionHas('password_reset_email', $user->email);

        $otp = null;

        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use ($user, &$otp): bool {
            $otp = $mail->otp;

            return $mail->hasTo($user->email)
                && preg_match('/^\d{6}$/', $mail->otp) === 1;
        });

        $this->assertNotNull($otp);
        $record = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        $this->assertNotNull($record);
        $this->assertTrue(Hash::check($otp, $record->token));
        $this->assertSame(
            CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d H:i'),
            CarbonImmutable::parse($record->created_at, 'Asia/Jakarta')->format('Y-m-d H:i'),
        );
    }

    public function test_non_gmail_and_unregistered_addresses_are_rejected(): void
    {
        Mail::fake();

        User::factory()->create([
            'email' => 'pemilik.akun@yahoo.com',
        ]);

        $this->from(route('forgot-password'))
            ->post(route('forgot-password.send'), [
                'email' => 'pemilik.akun@yahoo.com',
            ])
            ->assertRedirect(route('forgot-password'))
            ->assertSessionHasErrors('email');

        $this->from(route('forgot-password'))
            ->post(route('forgot-password.send'), [
                'email' => 'belum.terdaftar@gmail.com',
            ])
            ->assertRedirect(route('forgot-password'))
            ->assertSessionHasErrors('email');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_otp_cannot_be_requested_again_within_sixty_seconds(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'pemilik.akun@gmail.com',
        ]);

        $this->post(route('forgot-password.send'), ['email' => $user->email])
            ->assertRedirect(route('reset-password'));

        $this->from(route('reset-password'))
            ->post(route('forgot-password.send'), ['email' => $user->email])
            ->assertRedirect(route('reset-password'))
            ->assertSessionHasErrors('email');

        Mail::assertSent(PasswordResetOtpMail::class, 1);
    }

    public function test_valid_otp_updates_the_password_and_user_can_log_in(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'pemilik.akun@gmail.com',
            'password' => 'password-lama-123',
        ]);

        $this->post(route('forgot-password.send'), ['email' => $user->email])
            ->assertRedirect(route('reset-password'));

        $otp = null;

        Mail::assertSent(PasswordResetOtpMail::class, function (PasswordResetOtpMail $mail) use (&$otp): bool {
            $otp = $mail->otp;

            return true;
        });

        $this->assertNotNull($otp);

        $this->post(route('reset-password.update'), [
            'email' => $user->email,
            'otp' => $otp,
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Password berhasil diperbarui. Silakan masuk dengan password baru Anda.');

        $this->assertTrue(Hash::check('password-baru-123', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'password-baru-123',
        ])->assertRedirect(route('customer.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_otp_is_rejected_without_changing_the_password(): void
    {
        $user = User::factory()->create([
            'email' => 'pemilik.akun@gmail.com',
            'password' => 'password-lama-123',
        ]);

        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make('123456'),
            'created_at' => CarbonImmutable::now('Asia/Jakarta'),
        ]);

        $this->withSession(['password_reset_email' => $user->email])
            ->from(route('reset-password'))
            ->post(route('reset-password.update'), [
                'email' => $user->email,
                'otp' => '654321',
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ])
            ->assertRedirect(route('reset-password'))
            ->assertSessionHasErrors([
                'otp' => 'Kode OTP salah. Periksa kembali kode yang dikirim ke email Anda.',
            ]);

        $this->assertTrue(Hash::check('password-lama-123', $user->fresh()->password));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_five_wrong_otp_attempts_cancel_the_token_and_preserve_the_password(): void
    {
        $user = User::factory()->create([
            'email' => 'pemilik.akun@gmail.com',
            'password' => 'password-lama-123',
        ]);

        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make('123456'),
            'created_at' => CarbonImmutable::now('Asia/Jakarta'),
        ]);

        $this->withSession(['password_reset_email' => $user->email]);

        foreach (range(1, 5) as $attempt) {
            $response = $this->from(route('reset-password'))->post(route('reset-password.update'), [
                'email' => $user->email,
                'otp' => '654321',
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ]);

            $response->assertRedirect(route('reset-password'))
                ->assertSessionHasErrors('otp');

            if ($attempt === 5) {
                $response->assertSessionHasErrors([
                    'otp' => 'Terlalu banyak percobaan OTP yang salah. Kode OTP telah dibatalkan, silakan minta kode baru.',
                ]);
            }
        }

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertTrue(Hash::check('password-lama-123', $user->fresh()->password));

        $this->from(route('reset-password'))
            ->post(route('reset-password.update'), [
                'email' => $user->email,
                'otp' => '123456',
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ])
            ->assertSessionHasErrors('otp');

        $this->assertTrue(Hash::check('password-lama-123', $user->fresh()->password));
    }

    public function test_expired_otp_is_rejected(): void
    {
        $user = User::factory()->create([
            'email' => 'pemilik.akun@gmail.com',
            'password' => 'password-lama-123',
        ]);

        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make('123456'),
            'created_at' => CarbonImmutable::now('Asia/Jakarta')->subMinutes(6),
        ]);

        $this->withSession(['password_reset_email' => $user->email])
            ->from(route('reset-password'))
            ->post(route('reset-password.update'), [
                'email' => $user->email,
                'otp' => '123456',
                'password' => 'password-baru-123',
                'password_confirmation' => 'password-baru-123',
            ])
            ->assertRedirect(route('reset-password'))
            ->assertSessionHasErrors([
                'otp' => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang OTP.',
            ]);

        $this->assertTrue(Hash::check('password-lama-123', $user->fresh()->password));
    }
}
