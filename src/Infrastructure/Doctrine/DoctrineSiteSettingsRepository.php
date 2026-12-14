<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Doctrine;

use AlexandreBulete\DddSiteBundle\Domain\Model\SiteSettings;
use AlexandreBulete\DddSiteBundle\Domain\Repository\SiteSettingsRepositoryInterface;
use AlexandreBulete\DddSiteBundle\Domain\Service\DomainEventPublisherInterface;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineSiteSettingsRepository implements SiteSettingsRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private DomainEventPublisherInterface $eventPublisher,
        // The name a site has before anyone saves its settings.
        private string $defaultName,
    ) {
    }

    public function get(): SiteSettings
    {
        return $this->em->find(SiteSettings::class, SiteSettings::KEY) ?? SiteSettings::defaults($this->defaultName);
    }

    public function save(SiteSettings $settings): void
    {
        $this->em->wrapInTransaction(function () use ($settings): void {
            $this->em->persist($settings);
            $this->em->flush();
            $this->eventPublisher->publishAll($settings->releaseEvents());
        });
    }
}
