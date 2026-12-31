<?php

namespace App\Services\JobDiscovery;

use App\Contracts\JobSourceConnector;
use Carbon\CarbonImmutable;
use RuntimeException;
use Throwable;

abstract class AbstractJobSourceConnector implements JobSourceConnector
{
    /**
     * @param  array<string>  $keywords
     * @param  array<string>  $workPreferences
     */
    protected function matchesPreferences(
        string $text,
        array $keywords,
        array $workPreferences,
        ?string $workType,
    ): bool {
        $normalizedText = mb_strtolower($text);
        $activeKeywords = array_filter($keywords, fn (string $keyword): bool => trim($keyword) !== '');

        if ($activeKeywords !== []) {
            $keywordMatches = false;

            foreach ($activeKeywords as $keyword) {
                if (str_contains($normalizedText, mb_strtolower(trim($keyword)))) {
                    $keywordMatches = true;
                    break;
                }
            }

            if (! $keywordMatches) {
                return false;
            }
        }

        return $workType === null
            || $workPreferences === []
            || in_array($workType, $workPreferences, true);
    }

    /**
     * @param  array<string>  $locations
     */
    protected function normalizeLocation(string $sourceLocation, array $locations): ?string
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

    protected function normalizePublishedAt(mixed $value, bool $unixTimestamp = false): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            if ($unixTimestamp) {
                if (! is_numeric($value)) {
                    throw new RuntimeException('Timestamp is not numeric.');
                }

                return CarbonImmutable::createFromTimestampUTC((int) $value);
            }

            return CarbonImmutable::parse((string) $value, 'UTC');
        } catch (Throwable $exception) {
            throw new RuntimeException('Job source returned an invalid publication date.', previous: $exception);
        }
    }

    protected function isValidSourceUrl(string $url): bool
    {
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        return in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    protected function plainText(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/', ' ', $text) ?: '');
    }

    protected function searchableText(array $values): string
    {
        $parts = [];

        foreach ($values as $value) {
            if (is_array($value)) {
                foreach ($value as $item) {
                    if (is_scalar($item)) {
                        $parts[] = (string) $item;
                    }
                }
            } elseif (is_scalar($value)) {
                $parts[] = (string) $value;
            }
        }

        return $this->plainText(implode(' ', $parts));
    }
}
