<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Job;
use App\Infrastructure\Database\DatabaseConnection;
use App\Infrastructure\Repositories\SqliteJobRepository;
use PHPUnit\Framework\TestCase;

class SqliteJobRepositoryTest extends TestCase
{
    private SqliteJobRepository $repository;

    protected function setUp(): void
    {
        $pdo = DatabaseConnection::createInMemory();
        $this->repository = new SqliteJobRepository($pdo);
    }

    public function test_save_and_find_by_id(): void
    {
        $job = new Job(null, 'PHP Developer', 'Build REST APIs', 'Avature', 'Remote');
        $saved = $this->repository->save($job);

        $this->assertNotNull($saved->getId());
        $this->assertEquals('PHP Developer', $saved->getTitle());

        $found = $this->repository->findById($saved->getId());
        $this->assertNotNull($found);
        $this->assertEquals($saved->getId(), $found->getId());
        $this->assertEquals('Avature', $found->getCompany());
    }

    public function test_find_all_without_query(): void
    {
        $this->repository->save(new Job(null, 'Backend Dev', 'PHP 8.3', 'Avature'));
        $this->repository->save(new Job(null, 'Frontend Dev', 'React', 'TechCo'));

        $all = $this->repository->findAll();
        $this->assertCount(2, $all);
    }

    public function test_find_all_with_query_filter(): void
    {
        $this->repository->save(new Job(null, 'PHP Senior Developer', 'Backend PHP', 'Avature'));
        $this->repository->save(new Job(null, 'Python Data Scientist', 'AI/ML models', 'DataCorp'));

        $results = $this->repository->findAll('PHP');
        $this->assertCount(1, $results);
        $this->assertEquals('PHP Senior Developer', $results[0]->getTitle());

        $companyResults = $this->repository->findAll('DataCorp');
        $this->assertCount(1, $companyResults);
        $this->assertEquals('DataCorp', $companyResults[0]->getCompany());

        $emptyResults = $this->repository->findAll('NonExistentKeyword');
        $this->assertCount(0, $emptyResults);
    }
}
