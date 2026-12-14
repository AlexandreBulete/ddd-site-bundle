<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine;

use AlexandreBulete\DddFoundation\Domain\ValueObject\LocaleVO;
use AlexandreBulete\DddSiteBundle\Domain\Model\SiteTranslation;
use AlexandreBulete\DddSiteBundle\Domain\Repository\SiteTranslationRepositoryInterface;
use AlexandreBulete\DddSiteBundle\Domain\Service\DomainEventPublisherInterface;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineSiteTranslationRepository implements SiteTranslationRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private DomainEventPublisherInterface $eventPublisher,
    ) {
    }

    public function find(LocaleVO $locale): ?SiteTranslation
    {
        return $this->em->find(SiteTranslation::class, $locale->value());
    }

    public function all(): array
    {
        /** @var list<SiteTranslation> $translations */
        $translations = $this->em->getRepository(SiteTranslation::class)->findBy([], ['locale' => 'ASC']);

        return $translations;
    }

    public function save(SiteTranslation $translation): void
    {
        $this->em->wrapInTransaction(function () use ($translation): void {
            $this->em->persist($translation);
            $this->em->flush();
            $this->eventPublisher->publishAll($translation->releaseEvents());
        });
    }
}
