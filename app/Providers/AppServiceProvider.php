<?php

namespace App\Providers;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use RuntimeException;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransportFactory;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mailer\Transport\TransportInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Mail::extend('gmail_ipv4', static function (array $config): TransportInterface {
            $host = (string) ($config['host'] ?? 'smtp.gmail.com');

            if (strcasecmp($host, 'smtp.gmail.com') === 0) {
                $ipv4Address = gethostbyname($host);

                if (filter_var($ipv4Address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
                    throw new RuntimeException('Tidak dapat menemukan alamat IPv4 untuk smtp.gmail.com.');
                }

                $config['host'] = $ipv4Address;
                $config['stream']['ssl']['peer_name'] = $host;
            }

            $scheme = $config['scheme'] ?? null;

            if (! $scheme) {
                $scheme = (int) ($config['port'] ?? 587) === 465 ? 'smtps' : 'smtp';
            }

            $transport = (new EsmtpTransportFactory)->create(new Dsn(
                $scheme,
                $config['host'] ?? 'localhost',
                $config['username'] ?? null,
                $config['password'] ?? null,
                $config['port'] ?? null,
                $config,
            ));

            if (! $transport instanceof EsmtpTransport) {
                throw new RuntimeException('Transport SMTP Gmail tidak dapat dikonfigurasi.');
            }

            $stream = $transport->getStream();

            if (! $stream instanceof SocketStream) {
                throw new RuntimeException('Socket transport SMTP Gmail tidak tersedia.');
            }

            $stream->setStreamOptions(array_replace_recursive(
                $stream->getStreamOptions(),
                $config['stream'] ?? [],
            ));

            return $transport;
        });
    }
}
