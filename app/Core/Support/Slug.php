<?php

declare(strict_types=1);

namespace App\Core\Support;

use Transliterator;

final class Slug
{
    private const MAX_LENGTH = 100;

    public static function from(string $value): string
    {
        $transliterator = Transliterator::create('Any-Latin; Latin-ASCII; Lower()');
        $ascii = $transliterator !== null ? (string) $transliterator->transliterate($value) : mb_strtolower($value);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $ascii), '-');

        return substr($slug, 0, self::MAX_LENGTH);
    }
}
