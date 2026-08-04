<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Domain\Subscription;
use App\Domain\SubscriptionRepositoryInterface;
use App\Router;
use InvalidArgumentException;

class SubscriptionController
{
    private SubscriptionRepositoryInterface $repository;
    private ?string $rawInput = null;

    public function __construct(SubscriptionRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function setRawInput(string $input): void
    {
        $this->rawInput = $input;
    }

    private function getRawInput(): string
    {
        if ($this->rawInput !== null) {
            return $this->rawInput;
        }
        return file_get_contents('php://input') ?: '';
    }

    public function create(): void
    {
        $input = $this->getRawInput();
        $data = json_decode($input, true);

        if (!is_array($data)) {
            Router::sendJson(['error' => 'Invalid JSON payload.'], 400);
            return;
        }

        $email = $data['email'] ?? '';
        $searchTerm = $data['search_term'] ?? null;

        if (trim((string)$email) === '') {
            Router::sendJson([
                'error' => 'Validation failed.',
                'details' => ['email' => 'Email address is required.'],
            ], 400);
            return;
        }

        try {
            $subscription = new Subscription(
                null,
                (string)$email,
                is_string($searchTerm) ? $searchTerm : null
            );

            $savedSubscription = $this->repository->save($subscription);

            Router::sendJson([
                'message' => 'Subscription created successfully.',
                'data' => $savedSubscription->toArray(),
            ], 201);
        } catch (InvalidArgumentException $e) {
            Router::sendJson([
                'error' => 'Validation failed.',
                'details' => ['email' => $e->getMessage()],
            ], 400);
        }
    }
}
