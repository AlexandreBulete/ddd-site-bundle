<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\State\Processor;

use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\AttachedMedia;
use AlexandreBulete\DddSiteBundle\Application\Command\ChangeSiteIdentity\ChangeSiteIdentityCommand;
use AlexandreBulete\DddSiteBundle\Application\Command\ChangeSiteLogo\ChangeSiteLogoCommand;
use AlexandreBulete\DddSiteBundle\Application\Command\RewriteSiteTexts\RewriteSiteTextsCommand;
use AlexandreBulete\DddSiteBundle\Application\Query\FindSiteSettings\FindSiteSettingsQuery;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;
use AlexandreBulete\DddSiteBundle\Domain\ValueObject\LogoId;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Resource\SiteSettingsResource;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\State\Provider\SiteSettingsItemProvider;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProcessorInterface;
use Webmozart\Assert\Assert;

/**
 * One form, three intents: each section that changed is its own use case.
 * A logo uploaded here goes to the media library; the one it replaces
 * leaves the library, unless something else still shows it.
 */
final readonly class UpdateSiteSettingsProcessor implements ProcessorInterface
{
    public function __construct(
        private CommandBusInterface $commandBus,
        private QueryBusInterface $queryBus,
        private AttachedMedia $attached,
        private SiteSettingsItemProvider $provider,
    ) {
    }

    public function process(mixed $data, Operation $operation, Context $context): SiteSettingsResource
    {
        Assert::isInstanceOf($data, SiteSettingsResource::class);

        /** @var SiteSettings $settings */
        $settings = $this->queryBus->ask(new FindSiteSettingsQuery());

        $identity = $data->identity();
        $fields = $data->siteFields();
        if (!$identity->equals($settings->identity) || !$fields->equals($settings->fields)) {
            $this->commandBus->dispatch(new ChangeSiteIdentityCommand($identity, $fields));
        }
        $texts = $data->siteTexts();
        if (!$texts->equals($settings->texts)) {
            $this->commandBus->dispatch(new RewriteSiteTextsCommand($texts));
        }

        $previous = $settings->logo;
        $logo = $previous;
        if (null !== $data->logoFile) {
            $logo = LogoId::fromString((string) $this->attached->attach($data->logoFile, $identity->name));
        } elseif ($data->removeLogo) {
            $logo = null;
        }
        if ($logo !== $previous) {
            $this->commandBus->dispatch(new ChangeSiteLogoCommand($logo));
            if (null !== $previous) {
                $this->attached->release($previous);
            }
        }

        return $this->provider->resource();
    }
}
