<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Infrastructure\Http\HttpClientInterface;
use App\Infrastructure\Mail\MailtrapMailer;
use PHPUnit\Framework\TestCase;

class MailtrapMailerTest extends TestCase
{
    public function test_sends_email_successfully_via_mailtrap_api(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);

        $httpClient->expects($this->once())
            ->method('post')
            ->with(
                'https://send.api.mailtrap.io/api/send',
                $this->callback(function (string $body) {
                    $data = json_decode($body, true);
                    return is_array($data)
                        && $data['to'][0]['email'] === 'candidate@example.com'
                        && $data['subject'] === 'Test Subject'
                        && str_contains($data['html'], '<h1>Test HTML</h1>')
                        && $data['text'] === 'Test Text';
                }),
                [
                    'Authorization' => 'Bearer fake-api-token',
                    'Api-Token' => 'fake-api-token',
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ]
            )
            ->willReturn([
                'status_code' => 200,
                'body' => '{"success":true}',
                'headers' => [],
            ]);

        $mailer = new MailtrapMailer(
            $httpClient,
            'fake-api-token',
            null,
            'alerts@jobberwocky.com',
            'Jobberwocky'
        );

        $result = $mailer->send('candidate@example.com', 'Test Subject', '<h1>Test HTML</h1>', 'Test Text');
        $this->assertTrue($result);
    }

    public function test_returns_false_when_token_is_empty(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $httpClient->expects($this->never())->method('post');

        $mailer = new MailtrapMailer($httpClient, '');
        $this->assertFalse($mailer->send('user@example.com', 'Subj', '<p>Hi</p>'));
    }
}
