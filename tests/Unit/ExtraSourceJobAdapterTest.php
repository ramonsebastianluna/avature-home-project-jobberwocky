<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Infrastructure\Adapters\ExtraSourceJobAdapter;
use App\Infrastructure\Http\HttpClientInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ExtraSourceJobAdapterTest extends TestCase
{
    public function test_get_jobs_successfully_parses_json_and_xml_skills(): void
    {
        $mockHttpClient = $this->createMock(HttpClientInterface::class);

        $fakeJsonResponse = json_encode([
            'Argentina' => [
                [
                    'Jr Java Developer',
                    24000,
                    '<skills><skill>Java</skill><skill>OOP</skill></skills>'
                ]
            ],
            'Spain' => [
                [
                    'Sr PHP Developer',
                    45000,
                    '<skills><skill>PHP</skill><skill>Laravel</skill></skills>'
                ]
            ]
        ]);

        $mockHttpClient->expects($this->once())
            ->method('get')
            ->with('http://extra-source:8080/jobs')
            ->willReturn($fakeJsonResponse);

        $adapter = new ExtraSourceJobAdapter($mockHttpClient, 'http://extra-source:8080');
        $jobs = $adapter->getJobs();

        $this->assertCount(2, $jobs);

        $this->assertEquals('Jr Java Developer', $jobs[0]->getTitle());
        $this->assertEquals('Argentina', $jobs[0]->getLocation());
        $this->assertEquals('jobberwocky_extra_source', $jobs[0]->getSource());
        $this->assertEquals('External Source', $jobs[0]->getCompany());
        $this->assertStringContainsString('Java, OOP', $jobs[0]->getDescription());
        $this->assertStringContainsString('24,000', $jobs[0]->getDescription());

        $this->assertEquals('Sr PHP Developer', $jobs[1]->getTitle());
        $this->assertEquals('Spain', $jobs[1]->getLocation());
        $this->assertStringContainsString('PHP, Laravel', $jobs[1]->getDescription());
    }

    public function test_get_jobs_handles_http_client_exception(): void
    {
        $mockHttpClient = $this->createMock(HttpClientInterface::class);
        $mockHttpClient->expects($this->once())
            ->method('get')
            ->willThrowException(new RuntimeException('Connection timed out'));

        $adapter = new ExtraSourceJobAdapter($mockHttpClient, 'http://extra-source:8080');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed to fetch jobs from external source: Connection timed out');

        $adapter->getJobs();
    }

    public function test_get_jobs_handles_invalid_json(): void
    {
        $mockHttpClient = $this->createMock(HttpClientInterface::class);
        $mockHttpClient->expects($this->once())
            ->method('get')
            ->willReturn('not a json response');

        $adapter = new ExtraSourceJobAdapter($mockHttpClient, 'http://extra-source:8080');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid JSON payload returned from external source.');

        $adapter->getJobs();
    }
}
