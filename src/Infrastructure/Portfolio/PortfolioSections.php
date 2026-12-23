<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Portfolio;

use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicPages;
use AlexandreBulete\DddPortfolioBundle\Infrastructure\Routing\PublicRouteResolverInterface;

/**
 * The portfolio's sections (`ddd_site.public.portfolio_sections`): some
 * categories shown at their own address (/sketchbook), apart from the main
 * portfolio, which keeps every other one. A category belongs to a section by
 * the address of its original, in the default language.
 */
final class PortfolioSections implements PublicRouteResolverInterface
{
    /** The main portfolio. */
    public const string MAIN = '';

    /** @var array<string, string> original category id => section */
    private array $resolved = [];

    /**
     * @param array<string, list<string>> $sections section => the addresses of its categories
     */
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly array $sections = [],
    ) {
    }

    /**
     * @return list<string> the sections apart from the main portfolio
     */
    public function names(): array
    {
        return array_keys($this->sections);
    }

    /**
     * The section showing a work filed under this category, or the category.
     *
     * @param CategoryId|null $category the category's original; none for the main portfolio
     */
    public function of(?CategoryId $category): string
    {
        if (null === $category || [] === $this->sections) {
            return self::MAIN;
        }
        $key = (string) $category;
        if (!isset($this->resolved[$key])) {
            $this->resolved[$key] = self::MAIN;
            foreach ($this->categories->findByIds([$category]) as $original) {
                $this->resolved[$key] = $this->sectionOfSlug($original);
            }
        }

        return $this->resolved[$key];
    }

    /**
     * The routes of a section: its list, its categories, its works.
     *
     * @return array{index: string, category: string, work: string}
     */
    public static function routes(string $section): array
    {
        $base = self::MAIN === $section ? 'site_portfolio' : 'site_portfolio_' . self::routeKey($section);

        return ['index' => $base, 'category' => $base . '_category', 'work' => $base . '_work'];
    }

    /**
     * A section's name as a piece of route name: sketch-book → sketch_book.
     */
    public static function routeKey(string $section): string
    {
        return str_replace('-', '_', $section);
    }

    public function route(string $kind, CategoryId $category): ?string
    {
        $section = $this->of($category);
        if (self::MAIN === $section) {
            return null;
        }

        return self::routes($section)[PublicPages::WORK === $kind ? 'work' : 'category'];
    }

    private function sectionOfSlug(Category $original): string
    {
        foreach ($this->sections as $section => $slugs) {
            if (\in_array($original->slug->value(), $slugs, true)) {
                return $section;
            }
        }

        return self::MAIN;
    }
}
