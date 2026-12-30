<?php

namespace App\Contracts;

interface JobSourceConnector
{
    /**
     * @param  array<string>  $keywords
     * @param  array<string>  $locations
     * @return array<int, array<string, mixed>>
     */
    public function search(array $keywords, array $locations): array;
}
