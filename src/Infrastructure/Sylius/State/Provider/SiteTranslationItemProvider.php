<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\State\Provider;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSiteBundle\Application\Query\FindSiteTranslation\FindSiteTranslationQuery;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteTranslation;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Resource\SiteTranslationResource;
use AlexandreBulete\DddSiteBundle\Infrastructure\Config\ConfiguredSiteSchema;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Context\Option\RequestOption;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProviderInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The words of the language in the URL: one of the site's, not its default
 * one, written yet or not.
 */
final readonly class SiteTranslationItemProvider implements ProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private LocalesInterface $locales,
        private ConfiguredSiteSchema $schema,
    ) {
    }

    public function provide(Operation $operation, Context $context): SiteTranslationResource
    {
        $id = $context->get(RequestOption::class)?->request()->attributes->getString('id') ?? '';
        foreach ($this->locales->enabled() as $locale) {
            if ($locale->value() === $id && !$locale->equals($this->locales->default())) {
                return $this->resource($locale);
            }
        }

        throw new NotFoundHttpException(\sprintf('"%s" is not one of the site\'s other languages.', $id));
    }

    public function resource(LocaleVO $locale): SiteTranslationResource
    {
        /** @var SiteTranslation|null $translation */
        $translation = $this->queryBus->ask(new FindSiteTranslationQuery($locale));

        return SiteTranslationResource::of($locale->value(), $translation, array_keys($this->schema->texts()));
    }
}
