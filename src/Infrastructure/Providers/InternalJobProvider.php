<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use App\Domain\Job;
use App\Domain\JobProviderInterface;
use App\Domain\JobRepositoryInterface;

class InternalJobProvider implements JobProviderInterface
{
    private JobRepositoryInterface $repository;

    public function __construct(JobRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @param string|null $query
     * @return Job[]
     */
    public function getJobs(?string $query = null): array
    {
        return $this->repository->findAll($query);
    }
}
