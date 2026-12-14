<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Blog;

use AlexandreBulete\DddBlogBundle\Application\Check\PostChecker;
use AlexandreBulete\DddBlogBundle\Domain\Model\Post;
use AlexandreBulete\DddBlogBundle\Domain\Repository\CategoryRepositoryInterface;
use AlexandreBulete\DddBlogBundle\Domain\Repository\PostRepositoryInterface;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\CategoryId;
use AlexandreBulete\DddBlogBundle\Domain\ValueObject\PostId;
use AlexandreBulete\DddBlogBundle\Infrastructure\Symfony\PublicPages;
use AlexandreBulete\DddSeoBundle\Infrastructure\Check\SeoSubject;
use AlexandreBulete\DddSeoBundle\Infrastructure\Check\SeoSubjectInterface;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\Excerpt;
use AlexandreBulete\DddSiteBundle\Infrastructure\Seo\SubjectIds;
use AlexandreBulete\DddSiteBundle\Infrastructure\Twig\CurrentSite;

/**
 * A post's SEO variables, for the back office's checks: title, its first
 * category, description (its excerpt, else the start of its text), site,
 * and its address. A post template gives seo_head the same ones.
 */
final readonly class PostSeoSubject implements SeoSubjectInterface
{
    public function __construct(
        private PostRepositoryInterface $posts,
        private CategoryRepositoryInterface $categories,
        private PublicPages $publicPages,
        private CurrentSite $site,
    ) {
    }

    public function checkKind(): string
    {
        return PostChecker::KIND;
    }

    public function seoKind(): string
    {
        return PostSeoContent::KIND;
    }

    public function subjects(array $ids): array
    {
        $asGiven = SubjectIds::parse($ids, PostId::fromString(...));
        $posts = $this->posts->findByIds(array_values($asGiven));
        $firsts = array_values(array_filter(array_map(static fn (Post $post): ?CategoryId => $post->categoryIds[0] ?? null, $posts)));
        $names = [];
        foreach ($this->categories->findByIds($firsts) as $category) {
            $names[(string) $category->id] = $category->name;
        }

        $subjects = [];
        foreach ($posts as $post) {
            $first = $post->categoryIds[0] ?? null;
            $subjects[SubjectIds::given($asGiven, $post->id)] = new SeoSubject($post->id->toRfc4122(), [
                'title' => $post->title,
                'category' => null === $first ? null : ($names[(string) $first] ?? null),
                'description' => null !== $post->excerpt && '' !== $post->excerpt ? $post->excerpt : Excerpt::of($post->body),
                'site' => $this->site->name(),
                'url' => $this->publicPages->url('post', (string) $post->slug, $post->locale->value()),
            ]);
        }

        return $subjects;
    }
}
