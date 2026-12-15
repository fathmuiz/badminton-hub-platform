<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TestOtpMailCommand extends Command
{
    protected $signature = 'mail:test-otp {email : Alamat email penerima untuk pengujian SMTP}';

    protected $description = 'Uji koneksi SMTP dengan mengirim satu email percobaan.';

    public function handle(): int
    {
        $startedAt = microtime(true);
        $email = (string) $this->argument('email');
        $mailerConfig = (array) config('mail.mailers.smtp', []);
        $host = (string) ($mailerConfig['host'] ?? '(tidak diatur)');
        $port = (int) ($mailerConfig['port'] ?? 0);
        $scheme = $mailerConfig['scheme'] ?? ($port === 465 ? 'smtps' : 'smtp');
        $fromAddress = (string) config('mail.from.address', '(tidak diatur)');
        $resolvedAddress = gethostbyname('smtp.gmail.com');
        $resolvedIpv4 = filter_var($resolvedAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            ? $resolvedAddress
            : 'tidak ditemukan';

        $this->line("Host SMTP: {$host}");
        $this->line("Port: {$port}");
        $this->line("Skema/enkripsi: {$scheme}");
        $this->line("From: {$fromAddress}");
        $this->line("IPv4 smtp.gmail.com: {$resolvedIpv4}");

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Alamat email penerima tidak valid.');
            $this->line(sprintf('Total waktu: %.2f ms', (microtime(true) - $startedAt) * 1000));

            return self::FAILURE;
        }

        try {
            Mail::mailer('smtp')->raw(
                'Email ini hanya untuk menguji koneksi SMTP fitur reset password. Email ini tidak berisi OTP yang dapat digunakan.',
                function (Message $message) use ($email): void {
                    $message
                        ->to($email)
                        ->subject('Uji SMTP OTP - Hall GOR Badminton Lebah');
                },
            );

            $this->info("Email uji berhasil dikirim ke {$email}.");
            $this->line(sprintf('Total waktu: %.2f ms', (microtime(true) - $startedAt) * 1000));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Email uji gagal dikirim.');
            $this->line($this->formatException($exception));
            $this->line(sprintf('Total waktu: %.2f ms', (microtime(true) - $startedAt) * 1000));

            return self::FAILURE;
        }
    }

    private function formatException(Throwable $exception): string
    {
        $messages = [];
        $password = config('mail.mailers.smtp.password');

        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            $message = $current->getMessage();

            if (is_string($password) && $password !== '') {
                $message = str_replace($password, '[REDACTED]', $message);
            }

            $messages[] = $current::class.': '.$message;
        }

        return implode(PHP_EOL.'Caused by: ', $messages);
    }
}
