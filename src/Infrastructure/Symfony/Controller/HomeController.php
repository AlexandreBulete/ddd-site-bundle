<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller;

use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPosts\FindPublishedPostsQuery;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSiteBundle\Infrastructure\Blog\PostCards;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The home page: the site's texts, and its latest posts when it has a blog.
 * Template: @DddSite/theme/home.html.twig.
 */
final class HomeController extends AbstractController
{
    private const int LATEST_POSTS = 3;

    public function __construct(
        private readonly QueryBusInterface $queryBus,
        // Null without ddd-blog-bundle.
        private readonly ?PostCards $postCards = null,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $posts = null === $this->postCards ? [] : $this->postCards->of(
            $this->queryBus->ask(new FindPublishedPostsQuery(itemsPerPage: self::LATEST_POSTS, locale: LocaleVO::fromString($request->getLocale()))),
        );

        return $this->render('@DddSite/theme/home.html.twig', ['posts' => $posts]);
    }
}
