<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Form;

use AlexandreBulete\DddSiteBundle\Infrastructure\Config\ConfiguredSiteSchema;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Resource\SiteTranslationResource;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The words of one language: the tagline, then the same texts as the site
 * settings.
 */
final class SiteTranslationType extends AbstractType
{
    public function __construct(
        private readonly ConfiguredSiteSchema $schema,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('tagline', TextType::class, ['label' => 'site.settings.tagline', 'help' => 'site.settings.tagline_help', 'required' => false, 'section' => 'identity']);
        SiteTextsFields::addTexts($builder, $this->schema);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $sections = SiteTextsFields::sections($this->schema, withFields: false);
        $resolver->setDefaults([
            'data_class' => SiteTranslationResource::class,
            'sections' => ['identity' => ['label' => 'site.section.identity', 'help' => 'site.translation.identity_help']]
                + $sections['main'] + $sections['side'],
        ]);
    }
}
