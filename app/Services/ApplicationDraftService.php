<?php

namespace App\Services;

use App\Models\AiDocument;
use App\Models\CvVersion;
use App\Models\JobListing;
use InvalidArgumentException;
use RuntimeException;

class ApplicationDraftService
{
    public function __construct(private readonly OllamaClient $ollama) {}

    public function generate(JobListing $job, CvVersion $cvVersion, string $type, string $language): AiDocument
    {
        $validTypes = ['cv_tailoring', 'cover_letter', 'application_email'];
        if (! in_array($type, $validTypes, true)) {
            throw new InvalidArgumentException('Unsupported application document type.');
        }

        if (! in_array($language, ['id', 'en'], true)) {
            throw new InvalidArgumentException('Unsupported draft language.');
        }

        $sourceFacts = implode("\n", array_filter([
            $cvVersion->extracted_text,
            $job->title,
            $job->company,
            $job->location,
            $job->description,
        ]));

        $prompt = implode("\n\n", [
            'Create only a factual application draft.',
            'Use only facts present in the evidence below.',
            'Never invent candidate experience, education, skills, certifications, employment history, salary, job facts, company contact details, addresses, or dates.',
            'Use "unknown" or "not evidenced" for missing information.',
            'Do not claim that the application was submitted or that the user has applied.',
            'Return plain text only.',
            'Type: '.$type,
            'Language: '.($language === 'id' ? 'Indonesian' : 'English'),
            'EVIDENCE:',
            mb_substr($sourceFacts, 0, 30000),
        ]);

        $response = $this->ollama->chat(
            $prompt,
            null,
            'Write only evidence-grounded text. Never fabricate missing facts.',
        );

        $content = $response['message']['content'] ?? null;
        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('AI returned no draft content.');
        }

        $content = trim($content);
        $this->validateConsistency($content, $sourceFacts);

        return AiDocument::create([
            'user_id' => $cvVersion->profile->user_id,
            'job_listing_id' => $job->id,
            'cv_version_id' => $cvVersion->id,
            'type' => $type,
            'language' => $language,
            'content' => mb_substr($content, 0, 50000),
        ]);
    }

    private function validateConsistency(string $draft, string $sourceFacts): void
    {
        $normalizedDraft = mb_strtolower($draft);
        $normalizedSource = mb_strtolower($sourceFacts);

        $forbiddenClaims = [
            'i have been awarded',
            'i hold a degree',
            'i graduated',
            'i am certified',
            'i submitted',
            'application submitted',
            'automatically applied',
        ];

        foreach ($forbiddenClaims as $claim) {
            if (str_contains($normalizedDraft, $claim) && ! str_contains($normalizedSource, $claim)) {
                throw new RuntimeException('Draft contains an unsupported application claim.');
            }
        }

        if (preg_match('/\b(salary|gaji)\s*[:=]?\s*[^\n]{2,}/iu', $draft)
            && ! preg_match('/\b(salary|gaji)\s*[:=]?\s*[^\n]{2,}/iu', $sourceFacts)) {
            throw new RuntimeException('Draft contains an unsupported salary claim.');
        }
    }
}
