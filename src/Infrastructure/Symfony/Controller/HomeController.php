<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller;

use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPosts\FindPublishedPostsQuery;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPortfolioBundle\Application\Query\FindPublishedWorks\FindPublishedWorksQuery;
use AlexandreBulete\DddSiteBundle\Infrastructure\Blog\PostCards;
use AlexandreBulete\DddSiteBundle\Infrastructure\Portfolio\WorkCard;
use AlexandreBulete\DddSiteBundle\Infrastructure\Portfolio\WorkCards;
use AlexandreBulete\DddSiteBundle\Infrastructure\Testimonial\TestimonialQuotes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The home page: the site's texts, its latest posts when it has a blog, its
 * featured works when it has a portfolio, and its testimonials when it has
 * some.
 * Template: @DddSite/theme/home.html.twig.
 */
final class HomeController extends AbstractController
{
    private const int LATEST_POSTS = 3;
    private const int TESTIMONIALS = 3;
    private const int WORKS = 6;

    public function __construct(
        private readonly QueryBusInterface $queryBus,
        // Null without ddd-blog-bundle.
        private readonly ?PostCards $postCards = null,
        // Null without ddd-testimonial-bundle, or with `public.testimonials` off.
        private readonly ?TestimonialQuotes $testimonials = null,
        // Null without ddd-portfolio-bundle, or with `public.portfolio` off.
        private readonly ?WorkCards $workCards = null,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $locale = LocaleVO::fromString($request->getLocale());
        $posts = null === $this->postCards ? [] : $this->postCards->of(
            $this->queryBus->ask(new FindPublishedPostsQuery(itemsPerPage: self::LATEST_POSTS, locale: $locale)),
        );

        return $this->render('@DddSite/theme/home.html.twig', [
            'posts' => $posts,
            'works' => $this->works($locale),
            'testimonials' => $this->testimonials?->of($locale, self::TESTIMONIALS) ?? [],
        ]);
    }

    /**
     * The featured works, or the first ones when none is featured.
     *
     * @return list<WorkCard>
     */
    private function works(LocaleVO $locale): array
    {
        if (null === $this->workCards) {
            return [];
        }
        $works = $this->queryBus->ask(new FindPublishedWorksQuery(locale: $locale, featuredOnly: true, limit: self::WORKS));
        if ([] === $works) {
            $works = $this->queryBus->ask(new FindPublishedWorksQuery(locale: $locale, limit: self::WORKS));
        }

        return $this->workCards->of($works, $locale);
    }
}
