<?php

namespace App\Services\JobDiscovery;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class JobicyConnector extends AbstractJobSourceConnector
{
    public function sourceName(): string
    {
        return 'Jobicy';
    }

    public function sourceType(): string
    {
        return 'jobicy_public_api';
    }

    public function sourceUrl(): string
    {
        return 'https://jobicy.com/api/v2/remote-jobs';
    }

    public function search(array $keywords, array $locations, array $workPreferences = []): array
    {
        $response = Http::connectTimeout(5)
            ->timeout(20)
            ->acceptJson()
            ->withHeaders(['User-Agent' => 'JobHunter/1.0'])
            ->get($this->sourceUrl(), ['count' => 50]);

        if (! $response->successful()) {
            throw new RuntimeException('Jobicy returned HTTP '.$response->status());
        }

        $jobs = $response->json('jobs');

        if (! is_array($jobs)) {
            throw new RuntimeException('Jobicy returned an unexpected response format.');
        }

        $normalized = [];

        foreach ($jobs as $job) {
            if (! is_array($job)) {
                continue;
            }

            $title = trim((string) ($job['jobTitle'] ?? ''));
            $company = trim((string) ($job['companyName'] ?? ''));
            $sourceUrl = trim((string) ($job['url'] ?? ''));

            if ($title === '' || $company === '' || ! $this->isValidSourceUrl($sourceUrl)) {
                continue;
            }

            $description = $this->plainText((string) ($job['jobDescription'] ?? ''));
            $location = $this->normalizeLocation((string) ($job['jobGeo'] ?? ''), $locations);
            $workType = 'Remote';

            if (! $this->matchesPreferences(
                $this->searchableText([
                    $title,
                    $company,
                    $description,
                    $job['jobIndustry'] ?? [],
                    $job['jobType'] ?? [],
                    $job['jobGeo'] ?? '',
                ]),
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
                'published_at' => $this->normalizePublishedAt($job['pubDate'] ?? null),
                'application_method' => 'third_party_link',
                'retrieved_at' => now(),
                'raw_metadata' => $job,
            ];
        }

        return $normalized;
    }
}
