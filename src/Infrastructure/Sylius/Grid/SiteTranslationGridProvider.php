<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddSiteBundle\Application\Query\FindSiteTranslations\FindSiteTranslationsQuery;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteTranslation;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Resource\SiteTranslationResource;
use Pagerfanta\Adapter\ArrayAdapter;
use Pagerfanta\Pagerfanta;
use Pagerfanta\PagerfantaInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Config\ConfiguredSiteSchema;
use Sylius\Component\Grid\Data\DataProviderInterface;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;

/**
 * Every language of the site but the default one, written yet or not.
 */
final readonly class SiteTranslationGridProvider implements DataProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private LocalesInterface $locales,
        private ConfiguredSiteSchema $schema,
    ) {
    }

    /**
     * @return PagerfantaInterface<SiteTranslationResource>
     */
    public function getData(Grid $grid, Parameters $parameters): PagerfantaInterface
    {
        /** @var list<SiteTranslation> $written */
        $written = $this->queryBus->ask(new FindSiteTranslationsQuery());
        $byLocale = [];
        foreach ($written as $translation) {
            $byLocale[$translation->locale->value()] = $translation;
        }

        $rows = [];
        foreach ($this->locales->enabled() as $locale) {
            if (!$locale->equals($this->locales->default())) {
                $rows[] = SiteTranslationResource::of($locale->value(), $byLocale[$locale->value()] ?? null, array_keys($this->schema->texts()));
            }
        }

        return new Pagerfanta(new ArrayAdapter($rows));
    }
}
