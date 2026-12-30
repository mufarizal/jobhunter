<?php

namespace App\Services\JobMatching;

use InvalidArgumentException;

class JobMatchSchemaValidator
{
    /**
     * @return array{summary:string,classification:string,score:int,evidence:array<int,string>,skill_gaps:array<int,string>,recommendation:string}
     */
    public function validate(mixed $payload): array
    {
        if (! is_array($payload)) {
            throw new InvalidArgumentException('AI analysis must be a JSON object.');
        }

        foreach (['summary', 'classification', 'score', 'evidence', 'skill_gaps', 'recommendation'] as $field) {
            if (! array_key_exists($field, $payload)) {
                throw new InvalidArgumentException("AI analysis is missing field: {$field}");
            }
        }

        if (! is_string($payload['summary']) || trim($payload['summary']) === '') {
            throw new InvalidArgumentException('AI summary must be a non-empty string.');
        }

        if (! is_string($payload['classification']) || trim($payload['classification']) === '') {
            throw new InvalidArgumentException('AI classification must be a non-empty string.');
        }

        if (! is_int($payload['score'])) {
            throw new InvalidArgumentException('AI score must be an integer.');
        }

        $score = (int) $payload['score'];
        if ($score < 0 || $score > 100) {
            throw new InvalidArgumentException('AI score must be between 0 and 100.');
        }

        foreach (['evidence', 'skill_gaps'] as $field) {
            if (! is_array($payload[$field])) {
                throw new InvalidArgumentException("AI {$field} must be an array.");
            }

            foreach ($payload[$field] as $item) {
                if (! is_string($item) || trim($item) === '') {
                    throw new InvalidArgumentException("AI {$field} items must be non-empty strings.");
                }
            }
        }

        if (! is_string($payload['recommendation']) || trim($payload['recommendation']) === '') {
            throw new InvalidArgumentException('AI recommendation must be a non-empty string.');
        }

        return [
            'summary' => mb_substr(trim($payload['summary']), 0, 5000),
            'classification' => mb_substr(trim($payload['classification']), 0, 100),
            'score' => $score,
            'evidence' => array_slice(array_map(fn (string $item): string => mb_substr(trim($item), 0, 1000), $payload['evidence']), 0, 20),
            'skill_gaps' => array_slice(array_map(fn (string $item): string => mb_substr(trim($item), 0, 1000), $payload['skill_gaps']), 0, 20),
            'recommendation' => mb_substr(trim($payload['recommendation']), 0, 1000),
        ];
    }

    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }
}
