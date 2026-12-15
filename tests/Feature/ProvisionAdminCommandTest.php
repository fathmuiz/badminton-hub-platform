<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProvisionAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_gmail_admin_who_can_access_the_admin_dashboard(): void
    {
        $this->artisan('admin:provision', [
            '--name' => 'Admin Baru',
            '--email' => '  Admin.Baru@GMAIL.COM ',
        ])
            ->expectsQuestion('Password admin (minimal 8 karakter)', 'AdminPass123!')
            ->expectsQuestion('Konfirmasi password', 'AdminPass123!')
            ->expectsOutputToContain('Akun admin berhasil dibuat.')
            ->assertExitCode(0);

        $user = User::query()->where('email', 'admin.baru@gmail.com')->firstOrFail();

        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('AdminPass123!', $user->password));

        $this->actingAs($user)
            ->get('/admin/dashboard')
            ->assertOk();
    }

    public function test_it_rejects_an_email_outside_the_gmail_domain(): void
    {
        $this->artisan('admin:provision', [
            '--name' => 'Admin Invalid',
            '--email' => 'admin@example.com',
        ])
            ->expectsOutputToContain('Email wajib menggunakan alamat @gmail.com.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_it_rejects_a_password_shorter_than_eight_characters(): void
    {
        $this->artisan('admin:provision', [
            '--name' => 'Admin Singkat',
            '--email' => 'admin.singkat@gmail.com',
        ])
            ->expectsQuestion('Password admin (minimal 8 karakter)', 'short7')
            ->expectsQuestion('Konfirmasi password', 'short7')
            ->expectsOutputToContain('Password minimal 8 karakter.')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'admin.singkat@gmail.com']);
    }

    public function test_it_rejects_a_password_confirmation_that_does_not_match(): void
    {
        $this->artisan('admin:provision', [
            '--name' => 'Admin Konfirmasi',
            '--email' => 'admin.konfirmasi@gmail.com',
        ])
            ->expectsQuestion('Password admin (minimal 8 karakter)', 'AdminPass123!')
            ->expectsQuestion('Konfirmasi password', 'DifferentPass123!')
            ->expectsOutputToContain('Konfirmasi password tidak cocok.')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'admin.konfirmasi@gmail.com']);
    }

    public function test_it_promotes_an_existing_account_when_force_is_provided(): void
    {
        $user = User::factory()->create([
            'name' => 'Akun Customer',
            'email' => 'akun.existing@gmail.com',
            'role' => UserRole::Customer,
            'password' => Hash::make('OldPass123!'),
        ]);

        $this->artisan('admin:provision', [
            '--name' => 'Admin Diperbarui',
            '--email' => $user->email,
            '--force' => true,
        ])
            ->expectsQuestion('Password admin (minimal 8 karakter)', 'NewAdminPass123!')
            ->expectsQuestion('Konfirmasi password', 'NewAdminPass123!')
            ->expectsOutputToContain('Akun admin berhasil diperbarui.')
            ->assertExitCode(0);

        $user->refresh();

        $this->assertSame('Admin Diperbarui', $user->name);
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue(Hash::check('NewAdminPass123!', $user->password));
    }
}
