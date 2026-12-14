<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo;

use AlexandreBulete\DddFoundation\Domain\ValueObject\IdentifierVO;

/**
 * The ids the checks are asked for, read as identifiers: the back office
 * spells a ULID one way, the domain another, and the answer goes under the
 * id as given.
 */
final class SubjectIds
{
    /**
     * @template T of IdentifierVO
     *
     * @param list<string>        $ids
     * @param \Closure(string): T $parse
     *
     * @return array<string, T> by the id as given; an unreadable one is left out
     */
    public static function parse(array $ids, \Closure $parse): array
    {
        $parsed = [];
        foreach ($ids as $id) {
            try {
                $parsed[$id] = $parse($id);
            } catch (\InvalidArgumentException) {
            }
        }

        return $parsed;
    }

    /**
     * @param array<string, IdentifierVO> $asGiven
     */
    public static function given(array $asGiven, IdentifierVO $id): string
    {
        foreach ($asGiven as $given => $parsed) {
            if ($parsed->equals($id)) {
                return $given;
            }
        }

        return (string) $id;
    }
}
