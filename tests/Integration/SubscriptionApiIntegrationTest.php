<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Controllers\SubscriptionController;
use App\Infrastructure\Database\DatabaseConnection;
use App\Infrastructure\Repositories\SqliteSubscriptionRepository;
use PHPUnit\Framework\TestCase;

class SubscriptionApiIntegrationTest extends TestCase
{
    private SqliteSubscriptionRepository $repository;
    private SubscriptionController $controller;

    protected function setUp(): void
    {
        $pdo = DatabaseConnection::createInMemory();
        $this->repository = new SqliteSubscriptionRepository($pdo);
        $this->controller = new SubscriptionController($this->repository);
    }

    public function test_persists_subscriptions_in_sqlite_and_validates_payload(): void
    {
        // 1. Valid POST /subscriptions
        $payload = json_encode([
            'email' => 'tech-lead@example.com',
            'search_term' => 'Architecture',
        ]);
        $this->controller->setRawInput($payload);

        ob_start();
        $this->controller->create();
        $output = ob_get_clean();

        $this->assertNotFalse($output);
        $res = json_decode($output, true);
        $this->assertEquals(201, http_response_code());
        $this->assertEquals('Subscription created successfully.', $res['message']);

        // Verify in SQLite
        $stored = $this->repository->findAll();
        $this->assertCount(1, $stored);
        $this->assertEquals('tech-lead@example.com', $stored[0]->getEmail());
        $this->assertEquals('Architecture', $stored[0]->getSearchTerm());

        // 2. Invalid POST /subscriptions (bad email)
        $invalidPayload = json_encode([
            'email' => 'not-an-email',
            'search_term' => 'Architecture',
        ]);
        $this->controller->setRawInput($invalidPayload);

        ob_start();
        $this->controller->create();
        $outputErr = ob_get_clean();

        $this->assertNotFalse($outputErr);
        $resErr = json_decode($outputErr, true);
        $this->assertEquals(400, http_response_code());
        $this->assertEquals('Validation failed.', $resErr['error']);

        // Assert no new record inserted
        $this->assertCount(1, $this->repository->findAll());
    }
}
