<?php

namespace App\Contracts;

interface JobSourceConnector
{
    public function sourceName(): string;

    public function sourceType(): string;

    public function sourceUrl(): string;

    /**
     * @param  array<string>  $keywords
     * @param  array<string>  $locations
     * @param  array<string>  $workPreferences
     * @return array<int, array<string, mixed>>
     */
    public function search(array $keywords, array $locations, array $workPreferences = []): array;
}
