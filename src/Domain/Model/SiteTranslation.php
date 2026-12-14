<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Domain\Model;

use AlexandreBulete\DddFoundation\Domain\Model\RecordsEvents;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSiteBundle\Domain\Event\SiteTextsTranslated;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteIdentity;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteTexts;

/**
 * The site's words in a language other than its default one: the tagline
 * under its name and the texts around the content. The rest of the settings
 * (name, logo, fields) is the same in every language. One row per language,
 * under its code.
 */
final class SiteTranslation
{
    use RecordsEvents;

    private function __construct(
        public private(set) LocaleVO $locale,
        public private(set) string $tagline,
        public private(set) SiteTexts $texts,
        public private(set) \DateTimeImmutable $updatedAt,
    ) {
    }

    /**
     * The use case checks the language is one of the site's, and not its
     * default one (whose words live in SiteSettings).
     */
    public static function write(LocaleVO $locale, string $tagline, SiteTexts $texts, \DateTimeImmutable $at): self
    {
        $translation = new self($locale, self::assertTagline($tagline), $texts, $at);
        $translation->recordEvent(new SiteTextsTranslated($locale->value()));

        return $translation;
    }

    public function rewrite(string $tagline, SiteTexts $texts, \DateTimeImmutable $at): void
    {
        $tagline = self::assertTagline($tagline);
        if ($tagline === $this->tagline && $texts->equals($this->texts)) {
            return;
        }

        $this->tagline = $tagline;
        $this->texts = $texts;
        $this->updatedAt = $at;
        $this->recordEvent(new SiteTextsTranslated($this->locale->value()));
    }

    private static function assertTagline(string $tagline): string
    {
        return SiteIdentity::assertTagline(trim($tagline));
    }
}
