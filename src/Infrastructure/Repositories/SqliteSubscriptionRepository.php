<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Domain\Subscription;
use App\Domain\SubscriptionRepositoryInterface;
use DateTimeImmutable;
use PDO;

class SqliteSubscriptionRepository implements SubscriptionRepositoryInterface
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function save(Subscription $subscription): Subscription
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO subscriptions (email, search_term, created_at)
            VALUES (:email, :search_term, :created_at)
        ");

        $stmt->execute([
            ':email' => $subscription->getEmail(),
            ':search_term' => $subscription->getSearchTerm(),
            ':created_at' => $subscription->getCreatedAt()->format(DATE_ATOM),
        ]);

        $id = (int)$this->pdo->lastInsertId();

        return new Subscription(
            $id,
            $subscription->getEmail(),
            $subscription->getSearchTerm(),
            $subscription->getCreatedAt()
        );
    }

    /**
     * @return Subscription[]
     */
    public function findAll(): array
    {
        $stmt = $this->pdo->query("SELECT id, email, search_term, created_at FROM subscriptions ORDER BY id ASC");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $subscriptions = [];
        foreach ($rows as $row) {
            $createdAt = new DateTimeImmutable($row['created_at']);
            $subscriptions[] = new Subscription(
                (int)$row['id'],
                $row['email'],
                $row['search_term'] ?? null,
                $createdAt
            );
        }

        return $subscriptions;
    }
}
