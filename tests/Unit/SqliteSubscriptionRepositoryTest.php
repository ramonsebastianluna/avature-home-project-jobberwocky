<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Subscription;
use App\Infrastructure\Database\DatabaseConnection;
use App\Infrastructure\Repositories\SqliteSubscriptionRepository;
use PHPUnit\Framework\TestCase;

class SqliteSubscriptionRepositoryTest extends TestCase
{
    public function test_sqlite_subscription_repository_crud(): void
    {
        $pdo = DatabaseConnection::createInMemory();
        $repo = new SqliteSubscriptionRepository($pdo);

        $sub = new Subscription(null, 'test@example.com', 'PHP');
        $saved = $repo->save($sub);

        $this->assertNotNull($saved->getId());
        $this->assertEquals('test@example.com', $saved->getEmail());
        $this->assertEquals('PHP', $saved->getSearchTerm());

        $all = $repo->findAll();
        $this->assertCount(1, $all);
        $this->assertEquals($saved->getId(), $all[0]->getId());
        $this->assertEquals('test@example.com', $all[0]->getEmail());
    }
}
