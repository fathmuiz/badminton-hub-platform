<?php

$mailHost = (string) env('MAIL_HOST', 'smtp.gmail.com');
$isGmailHost = strcasecmp($mailHost, 'smtp.gmail.com') === 0;
$mailScheme = strtolower((string) env('MAIL_SCHEME', ''));
$mailEncryption = strtolower((string) env('MAIL_ENCRYPTION', ''));
$usesImplicitTls = $mailScheme === 'smtps' || in_array($mailEncryption, ['ssl', 'smtps'], true);
$usesStartTls = $mailScheme === 'smtp' || $mailEncryption === 'tls';
$defaultMailPort = $usesImplicitTls || (! $usesStartTls && $isGmailHost) ? 465 : 587;
$configuredMailPort = trim((string) env('MAIL_PORT', ''));
$mailPort = $configuredMailPort === '' ? $defaultMailPort : (int) $configuredMailPort;

if ($mailPort === 465 || $usesImplicitTls) {
    $mailScheme = 'smtps';
} elseif ($mailScheme === '') {
    $mailScheme = $mailEncryption === 'tls' ? 'smtp' : null;
}

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | This option controls the default mailer that is used to send all email
    | messages unless another mailer is explicitly specified when sending
    | the message. All additional mailers can be configured within the
    | "mailers" array. Examples of each type of mailer are provided.
    |
    */

    'default' => env('MAIL_MAILER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure all of the mailers used by your application plus
    | their respective settings. Several examples have been configured for
    | you and you are free to add your own as your application requires.
    |
    | Laravel supports a variety of mail "transport" drivers that can be used
    | when delivering an email. You may specify which one you're using for
    | your mailers below. You may also add additional mailers if needed.
    |
    | Supported: "smtp", "sendmail", "mailgun", "ses", "ses-v2",
    |            "postmark", "resend", "log", "array",
    |            "failover", "roundrobin"
    |
    */

    'mailers' => [

        'smtp' => [
            'transport' => $isGmailHost ? 'gmail_ipv4' : 'smtp',
            'scheme' => $mailScheme,
            'url' => env('MAIL_URL'),
            'host' => $mailHost,
            'port' => $mailPort,
            'username' => env('MAIL_USERNAME', 'gorbadmintonlebah@gmail.com'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => 10,
            'stream' => [
                'ssl' => [
                    'allow_self_signed' => false,
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
            ],
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'postmark' => [
            'transport' => 'postmark',
            // 'message_stream_id' => env('POSTMARK_MESSAGE_STREAM_ID'),
            // 'client' => [
            //     'timeout' => 5,
            // ],
        ],

        'resend' => [
            'transport' => 'resend',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
            'retry_after' => 60,
        ],

        'roundrobin' => [
            'transport' => 'roundrobin',
            'mailers' => [
                'ses',
                'postmark',
            ],
            'retry_after' => 60,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    |
    | You may wish for all emails sent by your application to be sent from
    | the same address. Here you may specify a name and address that is
    | used globally for all emails that are sent by your application.
    |
    */

    'from' => [
        'address' => $isGmailHost
            ? env('MAIL_USERNAME', 'gorbadmintonlebah@gmail.com')
            : env('MAIL_FROM_ADDRESS', env('MAIL_USERNAME', 'gorbadmintonlebah@gmail.com')),
        'name' => env('MAIL_FROM_NAME', 'Hall GOR Badminton Lebah'),
    ],

];
