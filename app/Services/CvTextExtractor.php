<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use Throwable;
use ZipArchive;

class CvTextExtractor
{
    public function extract(string $absolutePath, string $mimeType): ?string
    {
        try {
            if ($mimeType === 'application/pdf') {
                $result = Process::timeout(30)->run(['pdftotext', $absolutePath, '-']);

                return $result->successful() ? $this->normalize($result->output()) : null;
            }

            if ($mimeType === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
                $text = $this->extractDocxWithZipArchive($absolutePath);

                if ($text !== null) {
                    return $text;
                }

                $result = Process::timeout(30)->run(['unzip', '-p', $absolutePath, 'word/document.xml']);

                return $result->successful() ? $this->normalize(strip_tags($result->output())) : null;
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    private function extractDocxWithZipArchive(string $absolutePath): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            return null;
        }

        $archive = new ZipArchive;

        if ($archive->open($absolutePath) !== true) {
            return null;
        }

        $xml = $archive->getFromName('word/document.xml');
        $archive->close();

        if (! is_string($xml)) {
            return null;
        }

        $xml = str_replace(['</w:p>', '</w:tr>'], "\n", $xml);

        return $this->normalize(strip_tags($xml));
    }

    private function normalize(string $text): ?string
    {
        $text = preg_replace('/[^\S\r\n]+/', ' ', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", (string) $text);
        $text = trim((string) $text);

        return $text === '' ? null : $text;
    }

    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }
}
