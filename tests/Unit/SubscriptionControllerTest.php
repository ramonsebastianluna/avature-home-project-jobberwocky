<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Controllers\SubscriptionController;
use App\Infrastructure\Repositories\InMemorySubscriptionRepository;
use PHPUnit\Framework\TestCase;

class SubscriptionControllerTest extends TestCase
{
    private InMemorySubscriptionRepository $repository;
    private SubscriptionController $controller;

    protected function setUp(): void
    {
        $this->repository = new InMemorySubscriptionRepository();
        $this->controller = new SubscriptionController($this->repository);
    }

    public function test_create_subscription_successfully(): void
    {
        $payload = json_encode([
            'email' => 'subscriber@example.com',
            'search_term' => 'PHP',
        ]);

        $this->controller->setRawInput($payload);

        ob_start();
        $this->controller->create();
        $output = ob_get_clean();

        $this->assertNotFalse($output);
        $data = json_decode($output, true);

        $this->assertEquals(201, http_response_code());
        $this->assertEquals('Subscription created successfully.', $data['message']);
        $this->assertEquals('subscriber@example.com', $data['data']['email']);
        $this->assertEquals('PHP', $data['data']['search_term']);
    }

    public function test_create_subscription_fails_validation_on_empty_email(): void
    {
        $payload = json_encode([
            'email' => '',
            'search_term' => 'PHP',
        ]);

        $this->controller->setRawInput($payload);

        ob_start();
        $this->controller->create();
        $output = ob_get_clean();

        $this->assertNotFalse($output);
        $data = json_decode($output, true);

        $this->assertEquals(400, http_response_code());
        $this->assertEquals('Validation failed.', $data['error']);
    }

    public function test_create_subscription_fails_on_invalid_json(): void
    {
        $this->controller->setRawInput('invalid-json');

        ob_start();
        $this->controller->create();
        $output = ob_get_clean();

        $this->assertNotFalse($output);
        $data = json_decode($output, true);

        $this->assertEquals(400, http_response_code());
        $this->assertEquals('Invalid JSON payload.', $data['error']);
    }
}
