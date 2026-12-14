<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Domain\Repository;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteTranslation;

interface SiteTranslationRepositoryInterface
{
    public function find(LocaleVO $locale): ?SiteTranslation;

    /**
     * @return list<SiteTranslation>
     */
    public function all(): array;

    public function save(SiteTranslation $translation): void;
}
