<?php

declare(strict_types=1);

namespace App\Services\Mail;

/** Used when no SMTP server is configured: writes the email to the PHP error log instead of sending it. */
final class LogMailer implements MailerInterface
{
    public function send(string $to, string $subject, string $textBody): void
    {
        error_log("[mail] To: $to | Subject: $subject\n$textBody");
    }
}
