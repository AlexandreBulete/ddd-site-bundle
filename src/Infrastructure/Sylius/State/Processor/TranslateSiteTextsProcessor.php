<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\State\Processor;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSiteBundle\Application\Command\TranslateSiteTexts\TranslateSiteTextsCommand;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Resource\SiteTranslationResource;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\State\Provider\SiteTranslationItemProvider;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProcessorInterface;
use Webmozart\Assert\Assert;

final readonly class TranslateSiteTextsProcessor implements ProcessorInterface
{
    public function __construct(
        private CommandBusInterface $commandBus,
        private SiteTranslationItemProvider $provider,
    ) {
    }

    public function process(mixed $data, Operation $operation, Context $context): SiteTranslationResource
    {
        Assert::isInstanceOf($data, SiteTranslationResource::class);
        $locale = LocaleVO::fromString($data->id);

        $this->commandBus->dispatch(new TranslateSiteTextsCommand($locale, (string) $data->tagline, $data->siteTexts()));

        return $this->provider->resource($locale);
    }
}
