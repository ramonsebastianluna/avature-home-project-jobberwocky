<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Domain\Job;
use App\Domain\JobRepositoryInterface;
use App\Router;
use App\Services\JobAlertService;
use App\Services\SearchJobService;
use InvalidArgumentException;

class JobController
{
    private JobRepositoryInterface $repository;
    private ?SearchJobService $searchService;
    private ?JobAlertService $jobAlertService;
    private ?string $rawInput = null;

    public function __construct(
        JobRepositoryInterface $repository,
        ?SearchJobService $searchService = null,
        ?JobAlertService $jobAlertService = null
    ) {
        $this->repository = $repository;
        $this->searchService = $searchService;
        $this->jobAlertService = $jobAlertService;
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

        $title = $data['title'] ?? '';
        $description = $data['description'] ?? '';
        $company = $data['company'] ?? '';
        $location = $data['location'] ?? 'Remote';

        $errors = [];
        if (trim((string)$title) === '') {
            $errors['title'] = 'Job title is required.';
        }
        if (trim((string)$description) === '') {
            $errors['description'] = 'Job description is required.';
        }
        if (trim((string)$company) === '') {
            $errors['company'] = 'Job company is required.';
        }

        if (!empty($errors)) {
            Router::sendJson([
                'error' => 'Validation failed.',
                'details' => $errors,
            ], 400);
            return;
        }

        try {
            $job = new Job(
                null,
                (string)$title,
                (string)$description,
                (string)$company,
                (string)$location
            );

            $savedJob = $this->repository->save($job);

            if ($this->jobAlertService !== null) {
                $this->jobAlertService->notifyMatchingSubscribers($savedJob);
            }

            Router::sendJson([
                'message' => 'Job posted successfully.',
                'data' => $savedJob->toArray(),
            ], 201);
        } catch (InvalidArgumentException $e) {
            Router::sendJson(['error' => $e->getMessage()], 400);
        }
    }

    public function search(): void
    {
        $query = $_GET['q'] ?? $_GET['query'] ?? null;
        if (is_string($query)) {
            $query = trim($query);
        } else {
            $query = null;
        }

        if ($this->searchService !== null) {
            $jobs = $this->searchService->searchJobs($query);
        } else {
            $jobs = $this->repository->findAll($query);
        }

        $jobList = array_map(fn(Job $job) => $job->toArray(), $jobs);

        Router::sendJson([
            'data' => $jobList,
            'count' => count($jobList),
        ], 200);
    }
}
