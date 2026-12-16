<?php

declare(strict_types=1);

namespace App\Services\Mail;

use RuntimeException;

/** Minimal SMTP client (EHLO, optional STARTTLS/SSL, AUTH LOGIN) so the project needs no extra library. */
final class SmtpMailer implements MailerInterface
{
    /** @param array{host: string, port: int, username: ?string, password: ?string, encryption: ?string, from_address: string, from_name: string} $config */
    public function __construct(private readonly array $config)
    {
    }

    public function send(string $to, string $subject, string $textBody): void
    {
        $scheme = $this->config['encryption'] === 'ssl' ? 'ssl' : 'tcp';
        $socket = @stream_socket_client("$scheme://{$this->config['host']}:{$this->config['port']}", $errno, $error, 10);
        if ($socket === false) {
            throw new RuntimeException("SMTP connection failed: $error");
        }
        stream_set_timeout($socket, 10);

        try {
            $this->expect($socket, [220]);
            $this->command($socket, 'EHLO localhost', [250]);

            if ($this->config['encryption'] === 'tls') {
                $this->command($socket, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('SMTP STARTTLS failed.');
                }
                $this->command($socket, 'EHLO localhost', [250]);
            }

            if (!empty($this->config['username'])) {
                $this->command($socket, 'AUTH LOGIN', [334]);
                $this->command($socket, base64_encode($this->config['username']), [334]);
                $this->command($socket, base64_encode((string) $this->config['password']), [235]);
            }

            $this->command($socket, "MAIL FROM:<{$this->config['from_address']}>", [250]);
            $this->command($socket, "RCPT TO:<$to>", [250, 251]);
            $this->command($socket, 'DATA', [354]);
            $this->command($socket, $this->buildMessage($to, $subject, $textBody) . "\r\n.", [250]);
            $this->command($socket, 'QUIT', [221]);
        } finally {
            fclose($socket);
        }
    }

    private function buildMessage(string $to, string $subject, string $body): string
    {
        $headers = [
            'Date: ' . date('r'),
            'From: =?UTF-8?B?' . base64_encode($this->config['from_name']) . "?= <{$this->config['from_address']}>",
            "To: <$to>",
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];

        // Base64 body means no line can start with "." so no SMTP dot-stuffing is needed.
        return implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode($body)));
    }

    private function command($socket, string $line, array $expected): void
    {
        fwrite($socket, $line . "\r\n");
        $this->expect($socket, $expected);
    }

    private function expect($socket, array $expected): void
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }

        if (!in_array((int) substr($response, 0, 3), $expected, true)) {
            throw new RuntimeException('SMTP error: ' . trim($response));
        }
    }
}
