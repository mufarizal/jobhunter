<?php

namespace App\Services\JobDiscovery;

use App\Contracts\JobSourceConnector;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RemotiveConnector implements JobSourceConnector
{
    public function search(array $keywords, array $locations): array
    {
        $baseUrl = 'https://remotive.com/api/remote-jobs';
        $response = Http::connectTimeout(5)
            ->timeout(15)
            ->acceptJson()
            ->get($baseUrl, ['limit' => 100]);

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

            if ($title === '' || $company === '' || $sourceUrl === '') {
                continue;
            }

            $description = $this->plainText((string) ($job['description'] ?? ''));
            $location = $this->normalizeLocation((string) ($job['candidate_required_location'] ?? ''), $locations);

            if (! $this->matchesPreferences($title.' '.$description, $keywords)) {
                continue;
            }

            $normalized[] = [
                'external_id' => (string) ($job['id'] ?? ''),
                'source_url' => $sourceUrl,
                'title' => $title,
                'company' => $company,
                'location' => $location,
                'description' => $description,
                'work_type' => $this->normalizeWorkType((string) ($job['job_type'] ?? '')),
                'salary_min' => null,
                'salary_max' => null,
                'salary_currency' => null,
                'published_at' => $job['publication_date'] ?? null,
                'application_method' => 'third_party_link',
                'retrieved_at' => now(),
                'raw_metadata' => $job,
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<string>  $keywords
     */
    private function matchesPreferences(string $text, array $keywords): bool
    {
        if ($keywords === []) {
            return true;
        }

        $text = mb_strtolower($text);

        foreach ($keywords as $keyword) {
            if (str_contains($text, mb_strtolower($keyword))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string>  $locations
     */
    private function normalizeLocation(string $sourceLocation, array $locations): ?string
    {
        if ($sourceLocation === '') {
            return null;
        }

        $sourceLocationLower = mb_strtolower($sourceLocation);

        foreach ($locations as $location) {
            if (str_contains($sourceLocationLower, mb_strtolower($location))) {
                return $location;
            }
        }

        return $sourceLocation;
    }

    private function normalizeWorkType(string $jobType): ?string
    {
        return 'Remote';
    }

    private function plainText(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/', ' ', $text) ?: '');
    }
}
