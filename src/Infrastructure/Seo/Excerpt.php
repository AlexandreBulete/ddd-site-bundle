<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo;

/**
 * The start of a text, cut on a word: a description where none was written.
 */
final class Excerpt
{
    public static function of(?string $text, int $length = 160): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', (string) $text));
        if (mb_strlen($text) <= $length) {
            return $text;
        }
        $cut = mb_substr($text, 0, $length);
        $space = mb_strrpos($cut, ' ');

        return rtrim(false === $space ? $cut : mb_substr($cut, 0, $space), ' ,;:.') . '…';
    }
}
