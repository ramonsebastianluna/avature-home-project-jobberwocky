<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Job;
use App\Domain\MailerInterface;
use App\Domain\SubscriptionRepositoryInterface;
use App\Views\EmailTemplateRenderer;

class JobAlertService
{
    private SubscriptionRepositoryInterface $subscriptionRepository;
    private MailerInterface $mailer;

    public function __construct(
        SubscriptionRepositoryInterface $subscriptionRepository,
        MailerInterface $mailer
    ) {
        $this->subscriptionRepository = $subscriptionRepository;
        $this->mailer = $mailer;
    }

    public function notifyMatchingSubscribers(Job $job): int
    {
        $subscriptions = $this->subscriptionRepository->findAll();
        $notifiedCount = 0;

        foreach ($subscriptions as $subscription) {
            if ($subscription->matchesJob($job)) {
                $subject = sprintf('Nueva oferta laboral: %s en %s', $job->getTitle(), $job->getCompany());
                $rendered = EmailTemplateRenderer::renderJobAlert($job, $subscription);

                $sent = $this->mailer->send(
                    $subscription->getEmail(),
                    $subject,
                    $rendered['html'],
                    $rendered['text']
                );

                if ($sent) {
                    $notifiedCount++;
                }
            }
        }

        return $notifiedCount;
    }
}
