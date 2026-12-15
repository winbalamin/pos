<?php

namespace App\Support;

final class SearchTerm
{
    /**
     * Build a safe "contains" pattern for a SQL LIKE / ILIKE comparison.
     */
    public static function pattern(?string $term): ?string
    {
        $term = trim((string) $term);

        if ($term === '') {
            return null;
        }

        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
    }
}
