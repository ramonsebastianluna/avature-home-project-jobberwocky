<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Job;
use App\Domain\JobProviderInterface;
use Throwable;

class SearchJobService
{
    /**
     * @var JobProviderInterface[]
     */
    private array $providers;

    /**
     * @param JobProviderInterface[] $providers
     */
    public function __construct(array $providers)
    {
        $this->providers = $providers;
    }

    /**
     * Search and merge jobs from all registered providers.
     *
     * @param string|null $query
     * @return Job[]
     */
    public function searchJobs(?string $query = null): array
    {
        $allJobs = [];

        foreach ($this->providers as $provider) {
            try {
                $jobs = $provider->getJobs();
                foreach ($jobs as $job) {
                    if ($job instanceof Job) {
                        $allJobs[] = $job;
                    }
                }
            } catch (Throwable $e) {
                // Graceful degradation: Log or ignore external provider failures
                error_log(sprintf('[SearchJobService] Provider %s failed: %s', get_class($provider), $e->getMessage()));
            }
        }

        if ($query === null || trim($query) === '') {
            return $allJobs;
        }

        $normalizedQuery = mb_strtolower(trim($query));

        return array_values(array_filter($allJobs, function (Job $job) use ($normalizedQuery): bool {
            $searchableText = mb_strtolower(sprintf(
                '%s %s %s %s %s',
                $job->getTitle(),
                $job->getDescription(),
                $job->getCompany(),
                $job->getLocation(),
                $job->getSource()
            ));

            return str_contains($searchableText, $normalizedQuery);
        }));
    }
}
