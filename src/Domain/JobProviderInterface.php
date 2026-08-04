<?php

declare(strict_types=1);

namespace App\Domain;

interface JobProviderInterface
{
    /**
     * @param string|null $query
     * @return Job[]
     */
    public function getJobs(?string $query = null): array;
}
