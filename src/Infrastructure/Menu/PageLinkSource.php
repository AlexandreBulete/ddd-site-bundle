<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Menu;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddMenuBundle\Infrastructure\Link\LocalizedLinkSourceInterface;
use AlexandreBulete\DddMenuBundle\Infrastructure\Link\ResolvedLink;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\Repository\PageRepositoryInterface;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\PageId;
use AlexandreBulete\DddSiteBundle\Infrastructure\Page\PageAddresses;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The pages of the back office as menu destinations, by id: a page that
 * changes address keeps its links. A page offline is left out of the menus;
 * a page placed on a route of the site's own links there. In a menu of another
 * language, a link leads to the page's version in that language, and is left
 * out while there is none online.
 */
final readonly class PageLinkSource implements LocalizedLinkSourceInterface
{
    public const string KIND = 'page';

    public function __construct(
        private PageRepositoryInterface $pages,
        private PageAddresses $addresses,
        private TranslatorInterface $translator,
    ) {
    }

    public function kind(): string
    {
        return self::KIND;
    }

    public function label(): string
    {
        return 'site.menu.pages';
    }

    public function choices(): array
    {
        $choices = [];
        foreach ($this->pages->withoutPagination()->orderBy('title', 'asc') as $page) {
            /** @var Page $page */
            $label = $page->published ? $page->title : $this->translator->trans('site.menu.offline_page', ['%title%' => $page->title]);
            $choices[$label] = $page->id->toRfc4122();
        }

        return $choices;
    }

    public function resolve(string $reference): ?ResolvedLink
    {
        $page = $this->find($reference);

        return $page instanceof Page ? $this->link($page) : null;
    }

    public function resolveIn(string $reference, LocaleVO $locale): ?ResolvedLink
    {
        $page = $this->find($reference);
        if (!$page instanceof Page) {
            return null;
        }
        foreach ($this->pages->versionsOf($page->originalId()) as $version) {
            if ($version->locale->equals($locale)) {
                return $this->link($version);
            }
        }

        return null;
    }

    private function find(string $reference): ?Page
    {
        try {
            return $this->pages->findById(PageId::fromString($reference));
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    private function link(Page $page): ?ResolvedLink
    {
        if (!$page->published) {
            return null;
        }

        $url = $this->addresses->of($page);

        return null === $url ? null : new ResolvedLink($page->title, $url);
    }
}
