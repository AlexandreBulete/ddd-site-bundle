<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Resource\SiteSettingsResource;
use Sylius\Bundle\GridBundle\Builder\Action\UpdateAction;
use Sylius\Bundle\GridBundle\Builder\ActionGroup\ItemActionGroup;
use Sylius\Bundle\GridBundle\Builder\Field\DateTimeField;
use Sylius\Bundle\GridBundle\Builder\Field\StringField;
use Sylius\Component\Grid\Attribute\AsGrid;
use Sylius\Component\Grid\Builder\GridBuilderInterface;

/**
 * Lists the one set of settings, so that the back-office links and
 * breadcrumbs have somewhere to go.
 */
#[AsGrid(resourceClass: SiteSettingsResource::class, name: self::NAME)]
final class SiteSettingsGrid
{
    public const string NAME = 'site_settings';

    public function __invoke(GridBuilderInterface $gridBuilder): void
    {
        $gridBuilder
            ->setProvider(SiteSettingsGridProvider::class)
            ->addField(StringField::create('name')->setLabel('site.settings.name'))
            ->addField(StringField::create('tagline')->setLabel('site.settings.tagline'))
            ->addField(DateTimeField::create('updatedAt')->setLabel('sylius.ui.updated_at'))
            ->addActionGroup(ItemActionGroup::create(UpdateAction::create()))
        ;
    }
}
