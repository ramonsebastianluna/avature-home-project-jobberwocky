<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Job;
use App\Domain\MailerInterface;
use App\Domain\Subscription;
use App\Infrastructure\Repositories\InMemorySubscriptionRepository;
use App\Services\JobAlertService;
use PHPUnit\Framework\TestCase;

class JobAlertServiceTest extends TestCase
{
    public function test_notifies_matching_subscribers(): void
    {
        $repo = new InMemorySubscriptionRepository();
        $repo->save(new Subscription(null, 'php-dev@example.com', 'PHP'));
        $repo->save(new Subscription(null, 'java-dev@example.com', 'Java'));
        $repo->save(new Subscription(null, 'all-dev@example.com', null));

        $sentEmails = [];

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects($this->exactly(2))
            ->method('send')
            ->willReturnCallback(function (string $toEmail, string $subject, string $htmlBody, ?string $textBody) use (&$sentEmails) {
                $sentEmails[] = $toEmail;
                $this->assertStringContainsString('PHP Senior Engineer', $subject);
                $this->assertStringContainsString('PHP Senior Engineer', $htmlBody);
                $this->assertNotNull($textBody);
                return true;
            });

        $service = new JobAlertService($repo, $mailer);

        $job = new Job(
            '100',
            'PHP Senior Engineer',
            'We are hiring an expert in PHP and Docker',
            'Avature',
            'Remote'
        );

        $count = $service->notifyMatchingSubscribers($job);
        $this->assertEquals(2, $count);
        $this->assertEquals(['php-dev@example.com', 'all-dev@example.com'], $sentEmails);
    }
}
