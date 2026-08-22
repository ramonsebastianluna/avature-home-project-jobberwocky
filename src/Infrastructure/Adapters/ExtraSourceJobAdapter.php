<?php

declare(strict_types=1);

namespace App\Infrastructure\Adapters;

use App\Domain\Job;
use App\Domain\JobProviderInterface;
use App\Infrastructure\Http\HttpClientInterface;
use Exception;
use RuntimeException;
use SimpleXMLElement;

class ExtraSourceJobAdapter implements JobProviderInterface
{
    private HttpClientInterface $httpClient;
    private string $baseUrl;

    public function __construct(HttpClientInterface $httpClient, ?string $baseUrl = null)
    {
        $this->httpClient = $httpClient;
        $this->baseUrl = rtrim($baseUrl ?? (getenv('EXTRA_SOURCE_URL') ?: 'http://extra-source:8080'), '/');
    }

    /**
     * @param string|null $query
     * @return Job[]
     */
    public function getJobs(?string $query = null): array
    {
        $url = $this->baseUrl . '/jobs';
        
        try {
            $jsonString = $this->httpClient->get($url);
        } catch (Exception $e) {
            throw new RuntimeException('Failed to fetch jobs from external source: ' . $e->getMessage(), 0, $e);
        }

        $data = json_decode($jsonString, true);
        if (!is_array($data)) {
            throw new RuntimeException('Invalid JSON payload returned from external source.');
        }

        $jobs = [];

        foreach ($data as $country => $countryJobs) {
            if (!is_array($countryJobs)) {
                continue;
            }

            foreach ($countryJobs as $jobData) {
                if (!is_array($jobData) || count($jobData) < 3) {
                    continue;
                }

                $title = (string)$jobData[0];
                $salary = $jobData[1];
                $skillsXml = (string)$jobData[2];

                $skills = $this->parseSkillsXml($skillsXml);
                $skillsText = !empty($skills) ? implode(', ', $skills) : 'N/A';

                $description = sprintf('Skills: %s | Annual Salary: $%s', $skillsText, number_format((float)$salary));
                $company = 'External Source';
                $location = (string)$country;
                $source = 'jobberwocky_extra_source';
                $id = 'ext-' . md5($location . '-' . $title . '-' . $salary);

                $jobs[] = new Job(
                    $id,
                    $title,
                    $description,
                    $company,
                    $location,
                    $source
                );
            }
        }

        return $jobs;
    }

    /**
     * @param string $skillsXml
     * @return string[]
     */
    private function parseSkillsXml(string $skillsXml): array
    {
        $skillsXml = trim($skillsXml);
        if ($skillsXml === '') {
            return [];
        }

        $skills = [];
        libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($skillsXml);
            if ($xml instanceof SimpleXMLElement && isset($xml->skill)) {
                foreach ($xml->skill as $skill) {
                    $skills[] = (string)$skill;
                }
            }
        } catch (Exception $e) {
            // Fallback parsing if XML malformed
        }
        libxml_clear_errors();

        return $skills;
    }
}
