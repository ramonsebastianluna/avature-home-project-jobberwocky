<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Controllers\JobController;
use App\Infrastructure\Providers\InternalJobProvider;
use App\Infrastructure\Repositories\InMemoryJobRepository;
use App\Router;
use App\Services\SearchJobService;
use PHPUnit\Framework\TestCase;

class JobControllerTest extends TestCase
{
    private InMemoryJobRepository $repository;
    private JobController $controller;

    protected function setUp(): void
    {
        Router::$testingMode = true;
        $this->repository = new InMemoryJobRepository();
        $internalProvider = new InternalJobProvider($this->repository);
        $searchService = new SearchJobService([$internalProvider]);
        $this->controller = new JobController($this->repository, $searchService);
    }

    public function test_create_job_success(): void
    {
        $payload = json_encode([
            'title' => 'Senior PHP Engineer',
            'description' => 'Develop scalable microservices',
            'company' => 'Avature',
            'location' => 'Remote'
        ]);

        $this->controller->setRawInput($payload);

        // Capture output
        ob_start();
        $this->controller->create();
        $output = ob_get_clean();

        $response = json_decode($output, true);
        $this->assertEquals(201, http_response_code());
        $this->assertEquals('Job posted successfully.', $response['message']);
        $this->assertEquals('Senior PHP Engineer', $response['data']['title']);
        $this->assertEquals('Avature', $response['data']['company']);
    }

    public function test_create_job_validation_error(): void
    {
        $payload = json_encode([
            'title' => '',
            'description' => '',
            'company' => ''
        ]);

        $this->controller->setRawInput($payload);

        ob_start();
        $this->controller->create();
        $output = ob_get_clean();

        $response = json_decode($output, true);
        $this->assertEquals(400, http_response_code());
        $this->assertEquals('Validation failed.', $response['error']);
        $this->assertArrayHasKey('title', $response['details']);
        $this->assertArrayHasKey('description', $response['details']);
        $this->assertArrayHasKey('company', $response['details']);
    }

    public function test_search_jobs(): void
    {
        $_GET['q'] = 'PHP';

        // Pre-populate repository
        $payload = json_encode([
            'title' => 'Lead PHP Architect',
            'description' => 'Architect modern PHP applications',
            'company' => 'Avature',
            'location' => 'Mendoza'
        ]);

        $this->controller->setRawInput($payload);

        ob_start();
        $this->controller->create();
        ob_end_clean();

        ob_start();
        $this->controller->search();
        $output = ob_get_clean();

        $response = json_decode($output, true);
        $this->assertEquals(200, http_response_code());
        $this->assertEquals(1, $response['count']);
        $this->assertEquals('Lead PHP Architect', $response['data'][0]['title']);

        // Clean up $_GET
        unset($_GET['q']);
    }
}
