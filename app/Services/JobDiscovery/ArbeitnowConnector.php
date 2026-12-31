<?php

namespace App\Services\JobDiscovery;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ArbeitnowConnector extends AbstractJobSourceConnector
{
    public function sourceName(): string
    {
        return 'Arbeitnow';
    }

    public function sourceType(): string
    {
        return 'arbeitnow_public_api';
    }

    public function sourceUrl(): string
    {
        return 'https://www.arbeitnow.com/api/job-board-api';
    }

    public function search(array $keywords, array $locations, array $workPreferences = []): array
    {
        $response = Http::connectTimeout(5)
            ->timeout(20)
            ->acceptJson()
            ->withHeaders(['User-Agent' => 'JobHunter/1.0'])
            ->get($this->sourceUrl());

        if (! $response->successful()) {
            throw new RuntimeException('Arbeitnow returned HTTP '.$response->status());
        }

        $jobs = $response->json('data');

        if (! is_array($jobs)) {
            throw new RuntimeException('Arbeitnow returned an unexpected response format.');
        }

        $normalized = [];

        foreach ($jobs as $job) {
            if (! is_array($job)) {
                continue;
            }

            $title = trim((string) ($job['title'] ?? ''));
            $company = trim((string) ($job['company_name'] ?? ''));
            $sourceUrl = trim((string) ($job['url'] ?? ''));

            if ($title === '' || $company === '' || ! $this->isValidSourceUrl($sourceUrl)) {
                continue;
            }

            $description = $this->plainText((string) ($job['description'] ?? ''));
            $location = $this->normalizeLocation((string) ($job['location'] ?? ''), $locations);
            $workType = array_key_exists('remote', $job)
                ? (filter_var($job['remote'], FILTER_VALIDATE_BOOLEAN) ? 'Remote' : 'Onsite')
                : null;

            if (! $this->matchesPreferences(
                $this->searchableText([
                    $title,
                    $company,
                    $description,
                    $job['tags'] ?? [],
                    $job['location'] ?? '',
                ]),
                $keywords,
                $workPreferences,
                $workType,
            )) {
                continue;
            }

            $normalized[] = [
                'external_id' => (string) ($job['slug'] ?? $sourceUrl),
                'source_url' => $sourceUrl,
                'title' => $title,
                'company' => $company,
                'location' => $location,
                'description' => $description,
                'work_type' => $workType,
                'salary_min' => null,
                'salary_max' => null,
                'salary_currency' => null,
                'published_at' => $this->normalizePublishedAt($job['created_at'] ?? null, true),
                'application_method' => 'third_party_link',
                'retrieved_at' => now(),
                'raw_metadata' => $job,
            ];
        }

        return $normalized;
    }
}
