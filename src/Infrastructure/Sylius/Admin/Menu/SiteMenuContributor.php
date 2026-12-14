<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Admin\Menu;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddSyliusBundle\Admin\Menu\MenuContributorInterface;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;
use Knp\Menu\ItemInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * "Réglages du site" in the admin menu, for whom may change them, and the
 * site's words in its other languages on a multilingual site.
 */
#[AutoconfigureTag('app.menu_contributor', ['priority' => 5])]
final readonly class SiteMenuContributor implements MenuContributorInterface
{
    public function __construct(
        private AuthorizationCheckerInterface $authorization,
        private LocalesInterface $locales,
    ) {
    }

    public function contribute(ItemInterface $menu): void
    {
        if (!$this->authorization->isGranted('site.change_site_identity')) {
            return;
        }

        $site = $menu->addChild('site')
            ->setLabel('site.menu.root')
            ->setLabelAttribute('icon', 'tabler:world');
        $site->addChild('site_settings', ['route' => 'site_admin_site_settings_update', 'routeParameters' => ['id' => SiteSettings::KEY]])
            ->setLabel('site.settings.index');
        // The words of the other languages, where there are some.
        if ($this->locales->isMultilingual() && $this->authorization->isGranted('site.translate_site_texts')) {
            $site->addChild('site_translations', ['route' => 'site_admin_site_translation_index'])
                ->setLabel('site.translation.index');
        }
    }
}
