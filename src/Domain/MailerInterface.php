<?php

declare(strict_types=1);

namespace App\Domain;

interface MailerInterface
{
    public function send(string $toEmail, string $subject, string $htmlBody, ?string $textBody = null): bool;
}
