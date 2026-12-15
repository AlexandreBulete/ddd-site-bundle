<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller;

use AlexandreBulete\DddBlogBundle\Application\Query\FindCategoriesByIds\FindCategoriesByIdsQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindCategoryBySlug\FindCategoryBySlugQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindCategoryVersions\FindCategoryVersionsQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedCategories\FindPublishedCategoriesQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPost\FindPublishedPostQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPosts\FindPublishedPostsQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindPublishedPostVersions\FindPublishedPostVersionsQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindRelatedPosts\FindRelatedPostsQuery;
use AlexandreBulete\DddBlogBundle\Application\Query\FindTagsByIds\FindTagsByIdsQuery;
use AlexandreBulete\DddBlogBundle\Domain\Exception\NotFoundBySlugException;
use AlexandreBulete\DddBlogBundle\Domain\Model\Category;
use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSiteBundle\Infrastructure\Blog\PostCard;
use AlexandreBulete\DddSiteBundle\Infrastructure\Blog\PostCards;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The blog: its posts, a category's, a post. Templates:
 * @DddSite/theme/blog/index.html.twig and show.html.twig.
 */
final class BlogController extends AbstractController
{
    public function __construct(
        private readonly QueryBusInterface $queryBus,
        private readonly PostCards $postCards,
        private readonly int $postsPerPage = 9,
    ) {
    }

    public function index(Request $request): Response
    {
        return $this->listing($request, null);
    }

    public function category(Request $request, string $slug): Response
    {
        try {
            /** @var Category $category */
            $category = $this->queryBus->ask(new FindCategoryBySlugQuery(Slug::fromString($slug), self::locale($request)));
        } catch (NotFoundBySlugException|\InvalidArgumentException) {
            throw $this->createNotFoundException();
        }

        return $this->listing($request, $category);
    }

    public function show(Request $request, string $slug): Response
    {
        try {
            /** @var Post $post */
            $post = $this->queryBus->ask(new FindPublishedPostQuery(Slug::fromString($slug), self::locale($request)));
        } catch (NotFoundBySlugException|\InvalidArgumentException) {
            throw $this->createNotFoundException();
        }

        // The same post in the other languages it is online in, for the
        // language switcher and the hreflang links.
        /** @var list<Post> $versions */
        $versions = $this->queryBus->ask(new FindPublishedPostVersionsQuery($post->id));
        $alternates = [];
        foreach ($versions as $version) {
            $alternates[$version->locale->value()] = $this->generateUrl('site_post', ['slug' => $version->slug->value(), '_locale' => $version->locale->value()]);
        }

        return $this->render('@DddSite/theme/blog/show.html.twig', [
            'post' => $post,
            'categories' => [] === $post->categoryIds ? [] : $this->queryBus->ask(new FindCategoriesByIdsQuery($post->categoryIds)),
            'tags' => [] === $post->tagIds ? [] : $this->queryBus->ask(new FindTagsByIdsQuery($post->tagIds)),
            'related' => $this->postCards->of($this->queryBus->ask(new FindRelatedPostsQuery($post->id))),
            'alternates' => \count($alternates) > 1 ? $alternates : [],
        ]);
    }

    private function listing(Request $request, ?Category $category): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $locale = self::locale($request);

        // The featured post opens the first page of the whole blog only.
        $featured = null;
        if (null === $category && 1 === $page) {
            $featured = $this->postCards->of($this->queryBus->ask(new FindPublishedPostsQuery(itemsPerPage: 1, featuredOnly: true, locale: $locale)))[0] ?? null;
        }

        /** @var \Countable&iterable<Post> $posts */
        $posts = $this->queryBus->ask(new FindPublishedPostsQuery(page: $page, itemsPerPage: $this->postsPerPage, categoryId: $category?->id, locale: $locale));
        $cards = array_values(array_filter(
            $this->postCards->of($posts),
            static fn (PostCard $card): bool => null === $featured || !$card->post->id->equals($featured->post->id),
        ));

        return $this->render('@DddSite/theme/blog/index.html.twig', [
            'featured' => $featured,
            'posts' => $cards,
            'category' => $category,
            'categories' => $this->queryBus->ask(new FindPublishedCategoriesQuery($locale)),
            'page' => $page,
            'lastPage' => max(1, (int) ceil(\count($posts) / $this->postsPerPage)),
            'alternates' => null === $category ? [] : $this->categoryAlternates($category),
        ]);
    }

    /**
     * The same category in its other languages.
     *
     * @return array<string, string> locale => URL, empty with a single version
     */
    private function categoryAlternates(Category $category): array
    {
        /** @var list<Category> $versions */
        $versions = $this->queryBus->ask(new FindCategoryVersionsQuery($category->id));
        $alternates = [];
        foreach ($versions as $version) {
            $alternates[$version->locale->value()] = $this->generateUrl('site_blog_category', ['slug' => $version->slug->value(), '_locale' => $version->locale->value()]);
        }

        return \count($alternates) > 1 ? $alternates : [];
    }

    private static function locale(Request $request): LocaleVO
    {
        return LocaleVO::fromString($request->getLocale());
    }
}
