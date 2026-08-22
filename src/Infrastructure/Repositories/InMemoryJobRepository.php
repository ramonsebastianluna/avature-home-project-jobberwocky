<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Domain\Job;
use App\Domain\JobRepositoryInterface;

class InMemoryJobRepository implements JobRepositoryInterface
{
    /** @var array<string, Job> */
    private array $jobs = [];

    public function save(Job $job): Job
    {
        $id = $job->getId() ?? $this->generateUuid();
        $data = $job->toArray();
        $data['id'] = $id;

        $savedJob = Job::fromArray($data);
        $this->jobs[$id] = $savedJob;

        return $savedJob;
    }

    public function findAll(?string $query = null): array
    {
        $all = array_values($this->jobs);

        if ($query === null || trim($query) === '') {
            return $all;
        }

        $term = mb_strtolower(trim($query));

        return array_values(array_filter($all, function (Job $job) use ($term) {
            return str_contains(mb_strtolower($job->getTitle()), $term)
                || str_contains(mb_strtolower($job->getDescription()), $term)
                || str_contains(mb_strtolower($job->getCompany()), $term);
        }));
    }

    public function findById(string $id): ?Job
    {
        return $this->jobs[$id] ?? null;
    }

    private function generateUuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
