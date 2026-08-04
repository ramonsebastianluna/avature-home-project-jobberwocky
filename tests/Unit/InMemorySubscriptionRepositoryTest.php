<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Domain\Subscription;
use App\Infrastructure\Repositories\InMemorySubscriptionRepository;
use PHPUnit\Framework\TestCase;

class InMemorySubscriptionRepositoryTest extends TestCase
{
    public function test_save_and_find_all(): void
    {
        $repo = new InMemorySubscriptionRepository();

        $sub1 = new Subscription(null, 'user1@example.com', 'PHP');
        $sub2 = new Subscription(null, 'user2@example.com', 'Java');

        $saved1 = $repo->save($sub1);
        $saved2 = $repo->save($sub2);

        $this->assertEquals(1, $saved1->getId());
        $this->assertEquals(2, $saved2->getId());

        $all = $repo->findAll();
        $this->assertCount(2, $all);
        $this->assertEquals('user1@example.com', $all[0]->getEmail());
        $this->assertEquals('user2@example.com', $all[1]->getEmail());
    }
}
