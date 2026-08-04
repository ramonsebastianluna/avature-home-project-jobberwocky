<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Domain\Subscription;
use App\Domain\SubscriptionRepositoryInterface;

class InMemorySubscriptionRepository implements SubscriptionRepositoryInterface
{
    /** @var Subscription[] */
    private array $subscriptions = [];
    private int $nextId = 1;

    public function save(Subscription $subscription): Subscription
    {
        $saved = new Subscription(
            $subscription->getId() ?? $this->nextId++,
            $subscription->getEmail(),
            $subscription->getSearchTerm(),
            $subscription->getCreatedAt()
        );

        $this->subscriptions[] = $saved;
        return $saved;
    }

    /**
     * @return Subscription[]
     */
    public function findAll(): array
    {
        return $this->subscriptions;
    }
}
