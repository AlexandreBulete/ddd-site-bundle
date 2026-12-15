<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Controller;

use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddPageBundle\Application\Query\FindPublishedPage\FindPublishedPageQuery;
use AlexandreBulete\DddPageBundle\Application\Query\FindPublishedPageVersions\FindPublishedPageVersionsQuery;
use AlexandreBulete\DddPageBundle\Domain\Exception\PageNotFoundException;
use AlexandreBulete\DddPageBundle\Domain\Model\Page;
use AlexandreBulete\DddPageBundle\Domain\ValueObject\Slug;
use AlexandreBulete\DddSiteBundle\Infrastructure\Page\PageAddresses;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The pages at the root of the site (/legal-notice), in the language of the
 * address. Template: @DddSite/theme/page.html.twig.
 */
final class PageController extends AbstractController
{
    public function __construct(
        private readonly QueryBusInterface $queryBus,
        private readonly PageAddresses $addresses,
    ) {
    }

    public function __invoke(Request $request, string $slug): Response
    {
        try {
            /** @var Page $page */
            $page = $this->queryBus->ask(new FindPublishedPageQuery(Slug::fromString($slug), LocaleVO::fromString($request->getLocale())));
        } catch (PageNotFoundException|\InvalidArgumentException) {
            throw $this->createNotFoundException();
        }

        // A page placed on a route of its own (ddd_site.placement_routes)
        // has one address only.
        if ($this->addresses->isPlaced($page) && null !== ($url = $this->addresses->of($page))) {
            return $this->redirect($url, Response::HTTP_MOVED_PERMANENTLY);
        }

        // The same page in the other languages it is online in, for the
        // language switcher and the hreflang links.
        /** @var list<Page> $versions */
        $versions = $this->queryBus->ask(new FindPublishedPageVersionsQuery($page->id));
        $alternates = [];
        foreach ($versions as $version) {
            $alternates[$version->locale->value()] = $this->generateUrl('site_page', ['slug' => $version->slug->value(), '_locale' => $version->locale->value()]);
        }

        return $this->render('@DddSite/theme/page.html.twig', ['page' => $page, 'alternates' => \count($alternates) > 1 ? $alternates : []]);
    }
}
