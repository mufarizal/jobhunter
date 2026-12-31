<?php

namespace App\Services\JobDiscovery;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class RemoteOkConnector extends AbstractJobSourceConnector
{
    public function sourceName(): string
    {
        return 'Remote OK';
    }

    public function sourceType(): string
    {
        return 'remote_ok_public_api';
    }

    public function sourceUrl(): string
    {
        return 'https://remoteok.com/api';
    }

    public function search(array $keywords, array $locations, array $workPreferences = []): array
    {
        $response = Http::connectTimeout(5)
            ->timeout(20)
            ->acceptJson()
            ->withHeaders(['User-Agent' => 'JobHunter/1.0'])
            ->get($this->sourceUrl());

        if (! $response->successful()) {
            throw new RuntimeException('Remote OK returned HTTP '.$response->status());
        }

        $jobs = $response->json();

        if (! is_array($jobs)) {
            throw new RuntimeException('Remote OK returned an unexpected response format.');
        }

        $normalized = [];

        foreach ($jobs as $job) {
            if (! is_array($job)) {
                continue;
            }

            $title = trim((string) ($job['position'] ?? ''));
            $company = trim((string) ($job['company'] ?? ''));
            $sourceUrl = trim((string) ($job['url'] ?? ''));

            if ($title === '' || $company === '' || ! $this->isValidSourceUrl($sourceUrl)) {
                continue;
            }

            $description = $this->plainText((string) ($job['description'] ?? ''));
            $location = $this->normalizeLocation((string) ($job['location'] ?? 'Remote'), $locations);
            $workType = 'Remote';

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

            $publishedAt = isset($job['epoch'])
                ? $this->normalizePublishedAt($job['epoch'], true)
                : $this->normalizePublishedAt($job['date'] ?? null);

            $normalized[] = [
                'external_id' => (string) ($job['id'] ?? $sourceUrl),
                'source_url' => $sourceUrl,
                'title' => $title,
                'company' => $company,
                'location' => $location,
                'description' => $description,
                'work_type' => $workType,
                'salary_min' => isset($job['salary_min']) ? (int) $job['salary_min'] : null,
                'salary_max' => isset($job['salary_max']) ? (int) $job['salary_max'] : null,
                'salary_currency' => null,
                'published_at' => $publishedAt,
                'application_method' => 'third_party_link',
                'retrieved_at' => now(),
                'raw_metadata' => $job,
            ];
        }

        return $normalized;
    }
}
