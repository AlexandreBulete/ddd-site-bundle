<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Domain\Model;

use AlexandreBulete\DddFoundation\Domain\Model\RecordsEvents;
use AlexandreBulete\DddSiteBundle\Domain\Event\SiteLogoChanged;
use AlexandreBulete\DddSiteBundle\Domain\Event\SiteRenamed;
use AlexandreBulete\DddSiteBundle\Domain\Event\SiteTextsRewritten;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\LogoId;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteFields;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteIdentity;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\SiteTexts;

/**
 * What the back office sets about the public site as a whole: its identity,
 * its logo, the texts around the content. One row, under a fixed key.
 */
final class SiteSettings
{
    use RecordsEvents;

    public const string KEY = 'default';

    private function __construct(
        public private(set) string $key,
        public private(set) SiteIdentity $identity,
        public private(set) SiteFields $fields,
        public private(set) SiteTexts $texts,
        public private(set) ?LogoId $logo,
        public private(set) ?\DateTimeImmutable $updatedAt,
    ) {
    }

    /**
     * Until someone saves them: a name, no texts, no logo.
     */
    public static function defaults(string $name): self
    {
        return new self(self::KEY, new SiteIdentity($name), new SiteFields(), new SiteTexts(), null, null);
    }

    public function rename(SiteIdentity $identity, SiteFields $fields, \DateTimeImmutable $at): void
    {
        if ($identity->equals($this->identity) && $fields->equals($this->fields)) {
            return;
        }

        $this->identity = $identity;
        $this->fields = $fields;
        $this->updatedAt = $at;
        $this->recordEvent(new SiteRenamed());
    }

    public function rewrite(SiteTexts $texts, \DateTimeImmutable $at): void
    {
        if ($texts->equals($this->texts)) {
            return;
        }

        $this->texts = $texts;
        $this->updatedAt = $at;
        $this->recordEvent(new SiteTextsRewritten());
    }

    /**
     * A picture of the media library, or null for the name set in type.
     */
    public function changeLogo(?LogoId $logo, \DateTimeImmutable $at): void
    {
        if (null === $logo ? null === $this->logo : (null !== $this->logo && $logo->equals($this->logo))) {
            return;
        }

        $previous = $this->logo;
        $this->logo = $logo;
        $this->updatedAt = $at;
        $this->recordEvent(new SiteLogoChanged(null === $logo ? null : (string) $logo, null === $previous ? null : (string) $previous));
    }
}
