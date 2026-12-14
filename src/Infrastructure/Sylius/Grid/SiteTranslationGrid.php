<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Resource\SiteTranslationResource;
use Sylius\Bundle\GridBundle\Builder\Action\UpdateAction;
use Sylius\Bundle\GridBundle\Builder\ActionGroup\ItemActionGroup;
use Sylius\Bundle\GridBundle\Builder\Field\DateTimeField;
use Sylius\Bundle\GridBundle\Builder\Field\StringField;
use Sylius\Component\Grid\Attribute\AsGrid;
use Sylius\Component\Grid\Builder\GridBuilderInterface;

/**
 * The site's other languages, each with how many of its texts are written.
 */
#[AsGrid(resourceClass: SiteTranslationResource::class, name: self::NAME)]
final class SiteTranslationGrid
{
    public const string NAME = 'site_translations';

    public function __invoke(GridBuilderInterface $gridBuilder): void
    {
        $gridBuilder
            ->setProvider(SiteTranslationGridProvider::class)
            ->addField(StringField::create('language')->setLabel('site.translation.language'))
            ->addField(StringField::create('written')->setLabel('site.translation.written'))
            ->addField(DateTimeField::create('updatedAt')->setLabel('sylius.ui.updated_at'))
            ->addActionGroup(ItemActionGroup::create(UpdateAction::create()))
        ;
    }
}
