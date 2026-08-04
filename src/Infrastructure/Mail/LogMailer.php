<?php

declare(strict_types=1);

namespace App\Infrastructure\Mail;

use App\Domain\MailerInterface;

class LogMailer implements MailerInterface
{
    /** @var array<int, array{to: string, subject: string, html: string, text: ?string}> */
    private array $sentLogs = [];

    public function send(string $toEmail, string $subject, string $htmlBody, ?string $textBody = null): bool
    {
        $logEntry = [
            'to' => $toEmail,
            'subject' => $subject,
            'html' => $htmlBody,
            'text' => $textBody,
        ];

        $this->sentLogs[] = $logEntry;

        $logMessage = sprintf(
            "[LogMailer] Notification sent to <%s> | Subject: \"%s\"",
            $toEmail,
            $subject
        );

        error_log($logMessage);
        return true;
    }

    /**
     * @return array<int, array{to: string, subject: string, html: string, text: ?string}>
     */
    public function getSentLogs(): array
    {
        return $this->sentLogs;
    }
}
