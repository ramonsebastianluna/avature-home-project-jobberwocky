<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Domain\Job;
use App\Domain\JobRepositoryInterface;
use PDO;

class SqliteJobRepository implements JobRepositoryInterface
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function save(Job $job): Job
    {
        $id = $job->getId() ?? $this->generateUuid();
        $jobData = $job->toArray();
        $jobData['id'] = $id;

        $stmt = $this->pdo->prepare("
            INSERT INTO jobs (id, title, description, company, location, source, created_at)
            VALUES (:id, :title, :description, :company, :location, :source, :created_at)
        ");

        $stmt->execute([
            ':id' => $jobData['id'],
            ':title' => $jobData['title'],
            ':description' => $jobData['description'],
            ':company' => $jobData['company'],
            ':location' => $jobData['location'],
            ':source' => $jobData['source'],
            ':created_at' => $jobData['created_at'],
        ]);

        return Job::fromArray($jobData);
    }

    public function findAll(?string $query = null): array
    {
        if ($query === null || trim($query) === '') {
            $stmt = $this->pdo->query("SELECT * FROM jobs ORDER BY created_at DESC");
        } else {
            $searchTerm = '%' . trim($query) . '%';
            $stmt = $this->pdo->prepare("
                SELECT * FROM jobs
                WHERE title LIKE :q1 OR description LIKE :q2 OR company LIKE :q3
                ORDER BY created_at DESC
            ");
            $stmt->execute([
                ':q1' => $searchTerm,
                ':q2' => $searchTerm,
                ':q3' => $searchTerm,
            ]);
        }

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $jobs = [];

        foreach ($rows as $row) {
            $jobs[] = Job::fromArray($row);
        }

        return $jobs;
    }

    public function findById(string $id): ?Job
    {
        $stmt = $this->pdo->prepare("SELECT * FROM jobs WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return Job::fromArray($row);
    }

    private function generateUuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
