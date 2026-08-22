<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Job;
use App\Domain\JobProviderInterface;
use App\Services\SearchJobService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class SearchJobServiceTest extends TestCase
{
    public function test_search_jobs_merges_all_providers(): void
    {
        $localJob = new Job('1', 'PHP Backend Dev', 'Develop APIs', 'Avature', 'Remote', 'internal');
        $externalJob = new Job('ext-1', 'Java Engineer', 'Build services', 'External', 'USA', 'jobberwocky_extra_source');

        $provider1 = $this->createMock(JobProviderInterface::class);
        $provider1->expects($this->once())
            ->method('getJobs')
            ->willReturn([$localJob]);

        $provider2 = $this->createMock(JobProviderInterface::class);
        $provider2->expects($this->once())
            ->method('getJobs')
            ->willReturn([$externalJob]);

        $service = new SearchJobService([$provider1, $provider2]);
        $results = $service->searchJobs();

        $this->assertCount(2, $results);
        $this->assertEquals('PHP Backend Dev', $results[0]->getTitle());
        $this->assertEquals('Java Engineer', $results[1]->getTitle());
    }

    public function test_search_jobs_filters_by_query_string(): void
    {
        $localJob = new Job('1', 'PHP Backend Dev', 'Develop REST APIs', 'Avature', 'Remote', 'internal');
        $externalJob = new Job('ext-1', 'Java Engineer', 'Build backend services', 'External', 'USA', 'jobberwocky_extra_source');

        $provider = $this->createMock(JobProviderInterface::class);
        $provider->expects($this->any())
            ->method('getJobs')
            ->willReturn([$localJob, $externalJob]);

        $service = new SearchJobService([$provider]);
        
        $phpResults = $service->searchJobs('PHP');
        $this->assertCount(1, $phpResults);
        $this->assertEquals('PHP Backend Dev', $phpResults[0]->getTitle());

        $usaResults = $service->searchJobs('USA');
        $this->assertCount(1, $usaResults);
        $this->assertEquals('Java Engineer', $usaResults[0]->getTitle());
    }

    public function test_search_jobs_gracefully_handles_failing_provider(): void
    {
        $localJob = new Job('1', 'PHP Backend Dev', 'Develop APIs', 'Avature', 'Remote', 'internal');

        $workingProvider = $this->createMock(JobProviderInterface::class);
        $workingProvider->expects($this->once())
            ->method('getJobs')
            ->willReturn([$localJob]);

        $failingProvider = $this->createMock(JobProviderInterface::class);
        $failingProvider->expects($this->once())
            ->method('getJobs')
            ->willThrowException(new RuntimeException('External service unavailable'));

        $service = new SearchJobService([$workingProvider, $failingProvider]);
        $results = $service->searchJobs();

        // Should not throw, should return local jobs
        $this->assertCount(1, $results);
        $this->assertEquals('PHP Backend Dev', $results[0]->getTitle());
    }
}
