<?php

namespace App\Services\JobMatching;

use App\Models\CvVersion;
use App\Models\JobListing;
use App\Models\JobMatch;
use App\Services\OllamaClient;
use Illuminate\Support\Facades\DB;

class JobAnalysisService
{
    public function __construct(
        private readonly OllamaClient $ollama,
        private readonly JobMatchSchemaValidator $validator,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function analyze(JobListing $job, CvVersion $cvVersion, ?string $model = null): array
    {
        $cvText = trim((string) $cvVersion->extracted_text);
        $jobText = trim($job->title."\n".$job->company."\n".($job->location ?? '')."\n".$job->description);

        $prompt = implode("\n\n", [
            'Analyze the evidence below and return only valid JSON.',
            'Do not invent candidate experience, education, skills, salary, employment history, certifications, or job facts.',
            'If information is missing or not evidenced, state "unknown" or "not evidenced".',
            'Match score is an estimate and is not a probability of getting hired.',
            'Required JSON keys: summary, classification, score, evidence, skill_gaps, recommendation.',
            'summary: short job summary.',
            'classification: one concise classification.',
            'score: integer from 0 to 100.',
            'evidence: array of phrases grounded only in job and CV text.',
            'skill_gaps: array of missing or unverified skills.',
            'recommendation: a short recommendation with unknowns labeled.',
            'JOB TEXT:',
            mb_substr($jobText, 0, 12000),
            'CV TEXT:',
            mb_substr($cvText, 0, 20000),
        ]);

        $response = $this->ollama->chat(
            $prompt,
            $model,
            'Return only valid JSON. Never invent facts.',
        );

        $content = $response['message']['content'] ?? null;
        if (! is_string($content) || trim($content) === '') {
            throw new \RuntimeException('AI analysis returned no content.');
        }

        $payload = json_decode($this->extractJson($content), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException('AI analysis did not return valid JSON.');
        }

        $validated = $this->validator->validate($payload);

        return DB::transaction(function () use ($job, $cvVersion, $validated, $model): array {
            $selectedModel = $model ?: (string) config('ai.ollama.default_model', 'gemma4-hermes:latest');

            $match = JobMatch::query()->updateOrCreate(
                [
                    'job_listing_id' => $job->id,
                    'cv_version_id' => $cvVersion->id,
                ],
                [
                    'score' => $validated['score'],
                    'explanation' => json_encode([
                        'summary' => $validated['summary'],
                        'classification' => $validated['classification'],
                        'evidence' => $validated['evidence'],
                        'recommendation' => $validated['recommendation'],
                        'disclaimer' => 'Estimated match only; not a probability of getting hired.',
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'skill_gaps' => $validated['skill_gaps'],
                    'model' => $selectedModel,
                    'analyzed_at' => now(),
                ],
            );

            return [
                'match_id' => $match->id,
                ...$validated,
                'model' => $selectedModel,
                'cv_version_id' => $cvVersion->id,
            ];
        });
    }

    private function extractJson(string $content): string
    {
        $content = trim($content);

        if (str_starts_with($content, '```')) {
            $content = preg_replace('/^```(?:json)?\s*/i', '', $content) ?: $content;
            $content = preg_replace('/\s*```$/', '', $content) ?: $content;
        }

        $start = strpos($content, '{');
        $end = strrpos($content, '}');

        if ($start !== false && $end !== false && $end > $start) {
            return substr($content, $start, $end - $start + 1);
        }

        return $content;
    }
}
