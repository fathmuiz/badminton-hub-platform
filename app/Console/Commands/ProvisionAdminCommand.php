<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProvisionAdminCommand extends Command
{
    protected $signature = 'admin:provision
        {--name= : Nama akun admin}
        {--email= : Email admin dengan domain @gmail.com}
        {--force : Lewati konfirmasi untuk memperbarui akun yang sudah terdaftar}';

    protected $description = 'Buat atau perbarui akun admin.';

    public function handle(): int
    {
        $name = $this->option('name');
        if (! is_string($name) || trim($name) === '') {
            $name = $this->ask('Nama admin');
        }

        $email = $this->option('email');
        if (! is_string($email) || trim($email) === '') {
            $email = $this->ask('Email admin (@gmail.com)');
        }

        $name = trim((string) $name);
        $email = strtolower(trim((string) $email));

        $accountValidator = Validator::make([
            'name' => $name,
            'email' => $email,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'regex:/^[a-zA-Z0-9._%+-]+@gmail\.com$/i'],
        ], [
            'name.required' => 'Nama admin wajib diisi.',
            'name.max' => 'Nama admin maksimal 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.regex' => 'Email wajib menggunakan alamat @gmail.com.',
        ]);

        if ($accountValidator->fails()) {
            foreach ($accountValidator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();
        $isExistingUser = $user !== null;

        if ($isExistingUser && ! $this->option('force') && ! $this->confirm(
            "Email {$email} sudah terdaftar. Ubah akun ini menjadi admin dan perbarui password?",
            false,
        )) {
            $this->warn('Provisioning admin dibatalkan.');

            return self::FAILURE;
        }

        $password = $this->secret('Password admin (minimal 8 karakter)');
        $passwordConfirmation = $this->secret('Konfirmasi password');

        $passwordValidator = Validator::make([
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ], [
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password_confirmation.required' => 'Konfirmasi password wajib diisi.',
        ]);

        if ($passwordValidator->fails()) {
            foreach ($passwordValidator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user ??= new User;
        $user->name = $name;
        $user->email = $email;
        $user->password = Hash::make($passwordValidator->validated()['password']);
        $user->email_verified_at ??= now();
        $user->role = UserRole::Admin;
        $user->save();

        $this->info($isExistingUser ? 'Akun admin berhasil diperbarui.' : 'Akun admin berhasil dibuat.');

        return self::SUCCESS;
    }
}
