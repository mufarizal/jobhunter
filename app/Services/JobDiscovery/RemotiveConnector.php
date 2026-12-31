<?php

namespace App\Services\JobDiscovery;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class RemotiveConnector extends AbstractJobSourceConnector
{
    public function sourceName(): string
    {
        return 'Remotive';
    }

    public function sourceType(): string
    {
        return 'remotive_public_api';
    }

    public function sourceUrl(): string
    {
        return 'https://remotive.com/api/remote-jobs';
    }

    public function search(array $keywords, array $locations, array $workPreferences = []): array
    {
        $response = Http::connectTimeout(5)
            ->timeout(15)
            ->acceptJson()
            ->withHeaders(['User-Agent' => 'JobHunter/1.0'])
            ->get($this->sourceUrl(), ['limit' => 100]);

        if (! $response->successful()) {
            throw new RuntimeException('Remotive returned HTTP '.$response->status());
        }

        $jobs = $response->json('jobs');

        if (! is_array($jobs)) {
            throw new RuntimeException('Remotive returned an unexpected response format.');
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
            $location = $this->normalizeLocation((string) ($job['candidate_required_location'] ?? ''), $locations);
            $workType = 'Remote';

            if (! $this->matchesPreferences(
                $this->searchableText([$title, $company, $description, $job['category'] ?? '']),
                $keywords,
                $workPreferences,
                $workType,
            )) {
                continue;
            }

            $normalized[] = [
                'external_id' => (string) ($job['id'] ?? $sourceUrl),
                'source_url' => $sourceUrl,
                'title' => $title,
                'company' => $company,
                'location' => $location,
                'description' => $description,
                'work_type' => $workType,
                'salary_min' => null,
                'salary_max' => null,
                'salary_currency' => null,
                'published_at' => $this->normalizePublishedAt($job['publication_date'] ?? null),
                'application_method' => 'third_party_link',
                'retrieved_at' => now(),
                'raw_metadata' => $job,
            ];
        }

        return $normalized;
    }
}
