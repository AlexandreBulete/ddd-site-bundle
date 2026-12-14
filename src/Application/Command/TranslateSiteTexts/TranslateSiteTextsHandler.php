<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Application\Command\TranslateSiteTexts;

use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\SameLanguageException;
use AlexandreBulete\DddFoundation\Domain\Exception\Translation\UnknownLocaleException;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteTranslation;
use AlexandreBulete\DddSiteBundle\Domain\Repository\SiteTranslationRepositoryInterface;
use AlexandreBulete\DddSiteBundle\Domain\Service\SiteSchemaInterface;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class TranslateSiteTextsHandler
{
    public function __construct(
        private SiteTranslationRepositoryInterface $translations,
        private LocalesInterface $locales,
        private ClockInterface $clock,
        private SiteSchemaInterface $schema,
    ) {
    }

    public function __invoke(TranslateSiteTextsCommand $command): SiteTranslation
    {
        if (!$this->locales->isEnabled($command->locale)) {
            throw new UnknownLocaleException($command->locale);
        }
        // The default language's words are the settings themselves.
        if ($command->locale->equals($this->locales->default())) {
            throw new SameLanguageException($command->locale);
        }

        $this->schema->assertTexts($command->texts);

        $translation = $this->translations->find($command->locale);
        if (null === $translation) {
            $translation = SiteTranslation::write($command->locale, $command->tagline, $command->texts, $this->clock->now());
        } else {
            $translation->rewrite($command->tagline, $command->texts, $this->clock->now());
        }
        $this->translations->save($translation);

        return $translation;
    }
}
