<?php

declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;

class Job
{
    private ?string $id;
    private string $title;
    private string $description;
    private string $company;
    private string $location;
    private string $source;
    private string $createdAt;

    public function __construct(
        ?string $id,
        string $title,
        string $description,
        string $company,
        string $location = 'Remote',
        string $source = 'internal',
        ?string $createdAt = null
    ) {
        $title = trim($title);
        $description = trim($description);
        $company = trim($company);
        $location = trim($location);

        if ($title === '') {
            throw new InvalidArgumentException('Job title is required.');
        }

        if ($description === '') {
            throw new InvalidArgumentException('Job description is required.');
        }

        if ($company === '') {
            throw new InvalidArgumentException('Job company is required.');
        }

        $this->id = $id;
        $this->title = $title;
        $this->description = $description;
        $this->company = $company;
        $this->location = $location !== '' ? $location : 'Remote';
        $this->source = $source !== '' ? $source : 'internal';
        $this->createdAt = $createdAt ?? date('c');
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getCompany(): string
    {
        return $this->company;
    }

    public function getLocation(): string
    {
        return $this->location;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'company' => $this->company,
            'location' => $this->location,
            'source' => $this->source,
            'created_at' => $this->createdAt,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'] ?? null,
            $data['title'] ?? '',
            $data['description'] ?? '',
            $data['company'] ?? '',
            $data['location'] ?? 'Remote',
            $data['source'] ?? 'internal',
            $data['created_at'] ?? null
        );
    }
}
