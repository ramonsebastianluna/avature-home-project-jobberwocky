<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Job;
use App\Infrastructure\Repositories\InMemoryJobRepository;
use PHPUnit\Framework\TestCase;

class InMemoryJobRepositoryTest extends TestCase
{
    private InMemoryJobRepository $repository;

    protected function setUp(): void
    {
        $this->repository = new InMemoryJobRepository();
    }

    public function test_save_and_find_all_in_memory(): void
    {
        $job1 = new Job(null, 'Full Stack Dev', 'JS & PHP', 'Company A');
        $job2 = new Job(null, 'DevOps Engineer', 'Docker & CI/CD', 'Company B');

        $saved1 = $this->repository->save($job1);
        $saved2 = $this->repository->save($job2);

        $this->assertNotNull($saved1->getId());
        $this->assertNotNull($saved2->getId());

        $all = $this->repository->findAll();
        $this->assertCount(2, $all);

        $filtered = $this->repository->findAll('Docker');
        $this->assertCount(1, $filtered);
        $this->assertEquals('DevOps Engineer', $filtered[0]->getTitle());
    }

    public function test_find_by_id_returns_null_when_not_found(): void
    {
        $this->assertNull($this->repository->findById('invalid-id'));
    }
}
