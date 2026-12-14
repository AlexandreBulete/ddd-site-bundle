<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Domain\ValueObject;

/**
 * Who the site is: its name, and the tagline under it in its default
 * language. What else a site says about itself (the year it started, an
 * account on a network…) is its fields.
 */
final readonly class SiteIdentity
{
    public const int NAME_MAX_LENGTH = 80;
    public const int TAGLINE_MAX_LENGTH = 120;

    public string $name;
    public string $tagline;

    public function __construct(string $name, ?string $tagline = null)
    {
        $name = trim($name);
        $tagline = trim((string) $tagline);
        if ('' === $name || mb_strlen($name) > self::NAME_MAX_LENGTH) {
            throw new \InvalidArgumentException(sprintf('A site has a name of 1 to %d characters.', self::NAME_MAX_LENGTH));
        }
        self::assertTagline($tagline);
        $this->name = $name;
        $this->tagline = $tagline;
    }

    public static function assertTagline(string $tagline): string
    {
        if (mb_strlen($tagline) > self::TAGLINE_MAX_LENGTH) {
            throw new \InvalidArgumentException(sprintf('A tagline has %d characters at most.', self::TAGLINE_MAX_LENGTH));
        }

        return $tagline;
    }

    public function equals(self $other): bool
    {
        return $this->name === $other->name && $this->tagline === $other->tagline;
    }
}
