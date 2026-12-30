<?php

namespace App\Services\AiTools;

use App\Contracts\AiTool;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class SourcePageInspectionTool implements AiTool
{
    public function name(): string
    {
        return 'inspect_source_page';
    }

    public function description(): string
    {
        return 'Read a permitted public Remotive job page and return bounded plain text.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'url' => [
                    'type' => 'string',
                    'minLength' => 8,
                    'maxLength' => 2048,
                ],
            ],
            'required' => ['url'],
            'additionalProperties' => false,
        ];
    }

    public function execute(array $arguments): array
    {
        $url = (string) $arguments['url'];
        $parts = parse_url($url);

        if (($parts['scheme'] ?? null) !== 'https') {
            throw new InvalidArgumentException('Only HTTPS URLs are allowed.');
        }

        $host = mb_strtolower((string) ($parts['host'] ?? ''));
        $allowedDomains = array_map(
            fn (mixed $domain): string => mb_strtolower((string) $domain),
            (array) config('ai.tools.allowed_domains', ['remotive.com', 'www.remotive.com']),
        );
        if (! in_array($host, $allowedDomains, true)) {
            throw new InvalidArgumentException('Domain is not allowlisted.');
        }

        $response = Http::connectTimeout(5)
            ->timeout(15)
            ->withHeader('Accept', 'text/html')
            ->get($url);

        if (! $response->successful()) {
            throw new RuntimeException('Source page returned HTTP '.$response->status());
        }

        $html = (string) $response->body();
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/', ' ', $text) ?: '');

        return [
            'url' => $url,
            'text' => mb_substr($text, 0, 20000),
            'truncated' => mb_strlen($text) > 20000,
        ];
    }
}
