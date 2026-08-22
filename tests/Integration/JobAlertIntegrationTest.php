<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Controllers\JobController;
use App\Controllers\SubscriptionController;
use App\Domain\Job;
use App\Domain\Subscription;
use App\Infrastructure\Database\DatabaseConnection;
use App\Infrastructure\Mail\LogMailer;
use App\Infrastructure\Repositories\SqliteJobRepository;
use App\Infrastructure\Repositories\SqliteSubscriptionRepository;
use App\Services\JobAlertService;
use PHPUnit\Framework\TestCase;

class JobAlertIntegrationTest extends TestCase
{
    public function test_full_subscription_and_alert_flow_with_sqlite_and_log_mailer(): void
    {
        // 1. Initialize SQLite in-memory DB with real schema
        $pdo = DatabaseConnection::createInMemory();
        $jobRepository = new SqliteJobRepository($pdo);
        $subscriptionRepository = new SqliteSubscriptionRepository($pdo);

        $mailer = new LogMailer();
        $jobAlertService = new JobAlertService($subscriptionRepository, $mailer);

        $subscriptionController = new SubscriptionController($subscriptionRepository);
        $jobController = new JobController($jobRepository, null, $jobAlertService);

        // 2. Create subscriptions via Controller
        $subPayload1 = json_encode(['email' => 'php-candidate@example.com', 'search_term' => 'PHP']);
        $subscriptionController->setRawInput($subPayload1);

        ob_start();
        $subscriptionController->create();
        ob_end_clean();

        $subPayload2 = json_encode(['email' => 'java-candidate@example.com', 'search_term' => 'Java']);
        $subscriptionController->setRawInput($subPayload2);

        ob_start();
        $subscriptionController->create();
        ob_end_clean();

        // Verify subscriptions persisted in SQLite
        $allSubs = $subscriptionRepository->findAll();
        $this->assertCount(2, $allSubs);

        // 3. Post a new PHP job opportunity via JobController
        $jobPayload = json_encode([
            'title' => 'Senior PHP Engineer',
            'description' => 'Looking for an expert in PHP 8.3 and Clean Architecture.',
            'company' => 'Jobberwocky Corp',
            'location' => 'Remote',
        ]);
        $jobController->setRawInput($jobPayload);

        ob_start();
        $jobController->create();
        $output = ob_get_clean();

        $this->assertNotFalse($output);
        $response = json_decode($output, true);
        $this->assertEquals(201, http_response_code());
        $this->assertEquals('Job posted successfully.', $response['message']);

        // Verify job persisted in SQLite
        $allJobs = $jobRepository->findAll();
        $this->assertCount(1, $allJobs);
        $this->assertEquals('Senior PHP Engineer', $allJobs[0]->getTitle());

        // 4. Assert that LogMailer captured the notification specifically for php-candidate@example.com
        $logs = $mailer->getSentLogs();
        $this->assertCount(1, $logs);
        $this->assertEquals('php-candidate@example.com', $logs[0]['to']);
        $this->assertStringContainsString('Senior PHP Engineer', $logs[0]['subject']);
        $this->assertStringContainsString('Senior PHP Engineer', $logs[0]['html']);
        $this->assertStringContainsString('Senior PHP Engineer', $logs[0]['text']);
    }
}
