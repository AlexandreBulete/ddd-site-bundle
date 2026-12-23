<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Portfolio;

use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategories\FindPublishedCategoriesQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategories\PublishedCategory;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;

/**
 * The works as listed, and the categories shown in a language. A work points
 * to its category's original: each language shows its own version of it,
 * asked once per request and language.
 */
final class WorkCards
{
    /** @var array<string, list<PublishedCategory>> */
    private array $categories = [];

    public function __construct(
        private readonly QueryBusInterface $queryBus,
        private readonly PortfolioSections $sections,
    ) {
    }

    /**
     * @param iterable<Work> $works
     *
     * @return list<WorkCard>
     */
    public function of(iterable $works, LocaleVO $locale): array
    {
        $cards = [];
        foreach ($works as $work) {
            $cards[] = new WorkCard($work, $this->categoryOf($work, $locale), PortfolioSections::routes($this->sections->of($work->category))['work']);
        }

        return $cards;
    }

    /**
     * The works a section shows, in their order.
     *
     * @param iterable<Work> $works
     *
     * @return list<Work>
     */
    public function inSection(iterable $works, string $section): array
    {
        $kept = [];
        foreach ($works as $work) {
            if ($this->sections->of($work->category) === $section) {
                $kept[] = $work;
            }
        }

        return $kept;
    }

    /**
     * The categories of a section holding a work online in the language.
     *
     * @return list<PublishedCategory>
     */
    public function categoriesIn(string $section, LocaleVO $locale): array
    {
        return array_values(array_filter(
            $this->categories($locale),
            fn (PublishedCategory $item): bool => $this->sections->of($item->category->originalId()) === $section,
        ));
    }

    /**
     * The section showing a category.
     */
    public function sectionOf(Category $category): string
    {
        return $this->sections->of($category->originalId());
    }

    /**
     * The section showing a work.
     */
    public function sectionOfWork(Work $work): string
    {
        return $this->sections->of($work->category);
    }

    /**
     * The categories holding a work online in the language, in order.
     *
     * @return list<PublishedCategory>
     */
    public function categories(LocaleVO $locale): array
    {
        $key = $locale->value();
        if (!isset($this->categories[$key])) {
            /** @var list<PublishedCategory> $categories */
            $categories = $this->queryBus->ask(new FindPublishedCategoriesQuery($locale));
            $this->categories[$key] = $categories;
        }

        return $this->categories[$key];
    }

    /**
     * The language's version of a work's category, if it is shown there.
     */
    public function categoryOf(Work $work, LocaleVO $locale): ?Category
    {
        if (null === $work->category) {
            return null;
        }
        foreach ($this->categories($locale) as $item) {
            if ($item->category->originalId()->equals($work->category)) {
                return $item->category;
            }
        }

        return null;
    }

    /**
     * A category in each language it is shown in.
     *
     * @param list<LocaleVO> $locales
     *
     * @return array<string, Category> locale => its version there
     */
    public function versionsOf(Category $category, array $locales): array
    {
        $versions = [];
        foreach ($locales as $locale) {
            foreach ($this->categories($locale) as $item) {
                if ($item->category->originalId()->equals($category->originalId())) {
                    $versions[$locale->value()] = $item->category;
                }
            }
        }

        return $versions;
    }
}
