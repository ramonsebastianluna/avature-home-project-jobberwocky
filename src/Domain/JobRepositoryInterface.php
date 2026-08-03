<?php

declare(strict_types=1);

namespace App\Domain;

interface JobRepositoryInterface
{
    /**
     * Save a Job entity to storage.
     * If the Job doesn't have an ID, one will be generated and set on the returned Job.
     */
    public function save(Job $job): Job;

    /**
     * Find all jobs, optionally filtering by search query matching title, description, or company.
     *
     * @return Job[]
     */
    public function findAll(?string $query = null): array;

    /**
     * Find a job by its unique identifier.
     */
    public function findById(string $id): ?Job;
}
