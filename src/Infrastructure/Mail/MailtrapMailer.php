<?php

declare(strict_types=1);

namespace App\Infrastructure\Mail;

use App\Domain\MailerInterface;
use App\Infrastructure\Http\HttpClientInterface;
use RuntimeException;

class MailtrapMailer implements MailerInterface
{
    private HttpClientInterface $httpClient;
    private string $apiToken;
    private ?string $inboxId;
    private string $fromEmail;
    private string $fromName;

    public function __construct(
        HttpClientInterface $httpClient,
        string $apiToken,
        ?string $inboxId = null,
        string $fromEmail = 'alerts@jobberwocky.com',
        string $fromName = 'Jobberwocky Job Alerts'
    ) {
        $this->httpClient = $httpClient;
        $this->apiToken = trim($apiToken);
        $this->inboxId = ($inboxId !== null && trim($inboxId) !== '') ? trim($inboxId) : null;
        $this->fromEmail = trim($fromEmail);
        $this->fromName = trim($fromName);
    }

    public function send(string $toEmail, string $subject, string $htmlBody, ?string $textBody = null): bool
    {
        if ($this->apiToken === '') {
            error_log('[MailtrapMailer] Cannot send email: MAILTRAP_API_TOKEN is empty.');
            return false;
        }

        $payload = [
            'from' => [
                'email' => $this->fromEmail,
                'name' => $this->fromName,
            ],
            'to' => [
                ['email' => $toEmail],
            ],
            'subject' => $subject,
            'html' => $htmlBody,
        ];

        if ($textBody !== null && $textBody !== '') {
            $payload['text'] = $textBody;
        }

        $jsonPayload = json_encode($payload, JSON_THROW_ON_ERROR);
        $headers = [
            'Authorization' => 'Bearer ' . $this->apiToken,
            'Api-Token' => $this->apiToken,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        // Determine target URLs: Sandbox testing inbox URL vs Production Sending URL
        $urls = [];
        if ($this->inboxId !== null) {
            $urls[] = sprintf('https://sandbox.api.mailtrap.io/api/send/%s', $this->inboxId);
        }
        $urls[] = 'https://send.api.mailtrap.io/api/send';
        $urls[] = 'https://sandbox.api.mailtrap.io/api/send';

        foreach ($urls as $url) {
            try {
                $response = $this->httpClient->post($url, $jsonPayload, $headers);
                $statusCode = $response['status_code'] ?? 0;

                if ($statusCode >= 200 && $statusCode < 300) {
                    error_log(sprintf('[MailtrapMailer] Email successfully delivered to <%s> via Mailtrap API (%s - HTTP %d)', $toEmail, $url, $statusCode));
                    return true;
                }
            } catch (RuntimeException $e) {
                // Continue to next URL attempt
            }
        }

        error_log(sprintf(
            '[MailtrapMailer] Mailtrap API returned 401 Unauthorized for token "%s...". Verify MAILTRAP_API_TOKEN and MAILTRAP_INBOX_ID in .env',
            substr($this->apiToken, 0, 6)
        ));

        return false;
    }
}
