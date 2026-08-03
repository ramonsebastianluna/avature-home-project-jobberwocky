<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Job;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class JobTest extends TestCase
{
    public function test_can_create_valid_job(): void
    {
        $job = new Job(
            '123',
            'Software Engineer',
            'Develop awesome backend systems',
            'Avature',
            'Buenos Aires',
            'internal'
        );

        $this->assertEquals('123', $job->getId());
        $this->assertEquals('Software Engineer', $job->getTitle());
        $this->assertEquals('Develop awesome backend systems', $job->getDescription());
        $this->assertEquals('Avature', $job->getCompany());
        $this->assertEquals('Buenos Aires', $job->getLocation());
        $this->assertEquals('internal', $job->getSource());
        $this->assertNotEmpty($job->getCreatedAt());
    }

    public function test_throws_exception_when_title_is_empty(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Job title is required.');

        new Job(null, '', 'Description', 'Company');
    }

    public function test_throws_exception_when_description_is_empty(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Job description is required.');

        new Job(null, 'Title', '   ', 'Company');
    }

    public function test_throws_exception_when_company_is_empty(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Job company is required.');

        new Job(null, 'Title', 'Description', '');
    }

    public function test_to_array_and_from_array(): void
    {
        $data = [
            'id' => 'abc-123',
            'title' => 'Backend Developer',
            'description' => 'PHP 8.3 & REST API',
            'company' => 'Tech Corp',
            'location' => 'Remote',
            'source' => 'internal',
            'created_at' => '2026-08-03T00:00:00+00:00'
        ];

        $job = Job::fromArray($data);
        $this->assertEquals('abc-123', $job->getId());
        $this->assertEquals('Backend Developer', $job->getTitle());
        $this->assertEquals($data, $job->toArray());
    }
}
