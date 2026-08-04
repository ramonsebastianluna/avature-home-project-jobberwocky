<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use InvalidArgumentException;

class Subscription
{
    private ?int $id;
    private string $email;
    private ?string $searchTerm;
    private DateTimeImmutable $createdAt;

    public function __construct(
        ?int $id,
        string $email,
        ?string $searchTerm = null,
        ?DateTimeImmutable $createdAt = null
    ) {
        $email = trim($email);
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Invalid email address format.');
        }

        $searchTerm = $searchTerm !== null ? trim($searchTerm) : null;
        if ($searchTerm === '') {
            $searchTerm = null;
        }

        $this->id = $id;
        $this->email = strtolower($email);
        $this->searchTerm = $searchTerm;
        $this->createdAt = $createdAt ?? new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getSearchTerm(): ?string
    {
        return $this->searchTerm;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function matchesJob(Job $job): bool
    {
        if ($this->searchTerm === null || $this->searchTerm === '') {
            return true;
        }

        $term = mb_strtolower($this->searchTerm);
        $title = mb_strtolower($job->getTitle());
        $description = mb_strtolower($job->getDescription());

        return str_contains($title, $term) || str_contains($description, $term);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'search_term' => $this->searchTerm,
            'created_at' => $this->createdAt->format(DATE_ATOM),
        ];
    }
}
