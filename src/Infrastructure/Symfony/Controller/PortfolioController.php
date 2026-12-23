<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller;

use AlexandreBulete\DddFoundation\Application\Locale\LocalesInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedCategory\FindPublishedCategoryQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedWork\FindPublishedWorkQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedWorks\FindPublishedWorksQuery;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedWorkVersions\FindPublishedWorkVersionsQuery;
use AlexandreBulete\DddPortfolioBundle\Domain\Exception\CategoryNotFoundException;
use AlexandreBulete\DddPortfolioBundle\Domain\Exception\WorkNotFoundException;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Category;
use AlexandreBulete\DddPortfolioBundle\Domain\Model\Work;
use AlexandreBulete\DddPortfolioBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddSiteBundle\Infrastructure\Portfolio\PortfolioSections;
use AlexandreBulete\DddSiteBundle\Infrastructure\Portfolio\WorkCards;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The portfolio: all its works, a category's, a work. Templates:
 * @DddSite/theme/portfolio/index.html.twig and show.html.twig.
 *
 * Each section (PortfolioSections) has the same pages for its own
 * categories; a work or category asked at the wrong section's address is
 * sent to the right one.
 */
final class PortfolioController extends AbstractController
{
    private const int SAME_CATEGORY = 4;

    public function __construct(
        private readonly QueryBusInterface $queryBus,
        private readonly WorkCards $cards,
        private readonly LocalesInterface $locales,
    ) {
    }

    public function index(Request $request, string $section = PortfolioSections::MAIN): Response
    {
        return $this->listing($request, null, $section);
    }

    public function category(Request $request, string $slug, string $section = PortfolioSections::MAIN): Response
    {
        try {
            $category = $this->queryBus->ask(new FindPublishedCategoryQuery(Slug::fromString($slug), self::locale($request)))->category;
        } catch (CategoryNotFoundException|\InvalidArgumentException) {
            throw $this->createNotFoundException();
        }
        $actual = $this->cards->sectionOf($category);
        if ($actual !== $section) {
            return $this->redirectToRoute(PortfolioSections::routes($actual)['category'], ['slug' => $slug], Response::HTTP_MOVED_PERMANENTLY);
        }

        return $this->listing($request, $category, $section);
    }

    public function show(Request $request, string $slug, string $section = PortfolioSections::MAIN): Response
    {
        $locale = self::locale($request);
        try {
            /** @var Work $work */
            $work = $this->queryBus->ask(new FindPublishedWorkQuery(Slug::fromString($slug), $locale));
        } catch (WorkNotFoundException|\InvalidArgumentException) {
            throw $this->createNotFoundException();
        }
        $actual = $this->cards->sectionOfWork($work);
        if ($actual !== $section) {
            return $this->redirectToRoute(PortfolioSections::routes($actual)['work'], ['slug' => $slug], Response::HTTP_MOVED_PERMANENTLY);
        }
        $routes = PortfolioSections::routes($section);

        // The same work in the other languages it is online in, for the
        // language switcher and the hreflang links.
        /** @var list<Work> $versions */
        $versions = $this->queryBus->ask(new FindPublishedWorkVersionsQuery($work->id));
        $alternates = [];
        foreach ($versions as $version) {
            $alternates[$version->locale->value()] = $this->generateUrl($routes['work'], ['slug' => $version->slug->value(), '_locale' => $version->locale->value()]);
        }

        $same = [];
        if (null !== $work->category) {
            /** @var list<Work> $others */
            $others = $this->queryBus->ask(new FindPublishedWorksQuery(locale: $locale, category: $work->category, limit: self::SAME_CATEGORY + 1));
            $others = array_filter($others, static fn (Work $other): bool => !$other->id->equals($work->id));
            $same = \array_slice($this->cards->of($others, $locale), 0, self::SAME_CATEGORY);
        }

        return $this->render('@DddSite/theme/portfolio/show.html.twig', [
            'work' => $work,
            'category' => $this->cards->categoryOf($work, $locale),
            'same' => $same,
            'alternates' => \count($alternates) > 1 ? $alternates : [],
            'section' => $section,
            'routes' => $routes,
        ]);
    }

    private function listing(Request $request, ?Category $category, string $section): Response
    {
        $locale = self::locale($request);
        /** @var list<Work> $works */
        $works = $this->queryBus->ask(new FindPublishedWorksQuery(locale: $locale, category: $category?->originalId()));
        $routes = PortfolioSections::routes($section);

        return $this->render('@DddSite/theme/portfolio/index.html.twig', [
            'works' => $this->cards->of($this->cards->inSection($works, $section), $locale),
            'category' => $category,
            'categories' => $this->cards->categoriesIn($section, $locale),
            'alternates' => null === $category ? [] : $this->categoryAlternates($category, $routes['category']),
            'section' => $section,
            'routes' => $routes,
        ]);
    }

    /**
     * The same category in its other languages.
     *
     * @return array<string, string> locale => URL, empty with a single version
     */
    private function categoryAlternates(Category $category, string $route): array
    {
        $alternates = [];
        foreach ($this->cards->versionsOf($category, $this->locales->enabled()) as $locale => $version) {
            $alternates[$locale] = $this->generateUrl($route, ['slug' => $version->slug->value(), '_locale' => $locale]);
        }

        return \count($alternates) > 1 ? $alternates : [];
    }

    private static function locale(Request $request): LocaleVO
    {
        return LocaleVO::fromString($request->getLocale());
    }
}
