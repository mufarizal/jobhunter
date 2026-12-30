<?php

namespace App\Services\JobDiscovery;

use App\Models\JobListing;
use App\Models\JobSource;
use App\Models\JobSourceListing;
use Illuminate\Support\Facades\DB;

class JobListingImportService
{
    /**
     * @param  array<int, array<string, mixed>>  $jobs
     */
    public function import(JobSource $source, array $jobs): int
    {
        return DB::transaction(function () use ($source, $jobs): int {
            $imported = 0;

            foreach ($jobs as $job) {
                $fingerprint = hash('sha256', implode('|', [
                    mb_strtolower(trim((string) $job['title'])),
                    mb_strtolower(trim((string) $job['company'])),
                    mb_strtolower(trim((string) ($job['location'] ?? ''))),
                ]));

                $listing = JobListing::query()->firstOrCreate(
                    ['fingerprint' => $fingerprint],
                    [
                        'title' => $job['title'],
                        'company' => $job['company'],
                        'location' => $job['location'] ?? null,
                        'description' => $job['description'],
                        'work_type' => $job['work_type'] ?? null,
                        'salary_min' => null,
                        'salary_max' => null,
                        'salary_currency' => null,
                        'published_at' => $job['published_at'] ?? null,
                    ],
                );

                JobSourceListing::query()->updateOrCreate(
                    [
                        'job_source_id' => $source->id,
                        'external_id' => (string) ($job['external_id'] ?? ''),
                    ],
                    [
                        'job_listing_id' => $listing->id,
                        'source_url' => $job['source_url'],
                        'application_method' => $job['application_method'] ?? null,
                        'retrieved_at' => $job['retrieved_at'],
                        'raw_metadata' => $job['raw_metadata'] ?? null,
                    ],
                );

                $imported++;
            }

            return $imported;
        });
    }
}
