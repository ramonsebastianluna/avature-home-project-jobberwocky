<?php

declare(strict_types=1);

namespace App\Domain;

interface SubscriptionRepositoryInterface
{
    public function save(Subscription $subscription): Subscription;

    /**
     * @return Subscription[]
     */
    public function findAll(): array;
}
