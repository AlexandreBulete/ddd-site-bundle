<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Form;

use AlexandreBulete\DddMediaBundle\Infrastructure\Symfony\Form\Type\MediaUploadType;
use AlexandreBulete\DddSiteBundle\Infrastructure\Config\ConfiguredSiteSchema;
use AlexandreBulete\DddSiteBundle\Infrastructure\Sylius\Resource\SiteSettingsResource;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class SiteSettingsType extends AbstractType
{
    public function __construct(
        private readonly ConfiguredSiteSchema $schema,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // Identity
            ->add('name', TextType::class, ['label' => 'site.settings.name', 'section' => 'identity'])
            ->add('tagline', TextType::class, ['label' => 'site.settings.tagline', 'help' => 'site.settings.tagline_help', 'required' => false, 'section' => 'identity'])
        ;
        SiteTextsFields::addFields($builder, $this->schema);
        $builder
            ->add('logoFile', MediaUploadType::class, ['label' => 'site.settings.logo', 'help' => 'site.settings.logo_help', 'section' => 'logo', 'label_attr' => ['class' => 'visually-hidden']])
            ->add('removeLogo', CheckboxType::class, ['label' => 'site.settings.remove_logo', 'required' => false, 'section' => 'logo'])
        ;
        SiteTextsFields::addTexts($builder, $this->schema);

        // The current logo, shown above the field; nothing to take off without one.
        $builder->addEventListener(FormEvents::PRE_SET_DATA, static function (FormEvent $event): void {
            $settings = $event->getData();
            $form = $event->getForm();
            if (!$settings instanceof SiteSettingsResource || null === $settings->logoUrl) {
                $form->remove('removeLogo');

                return;
            }
            $form->add('logoFile', MediaUploadType::class, [
                'label' => 'site.settings.logo',
                'help' => \sprintf('<img src="%s" alt="" style="display:block;max-height:80px;margin:8px 0">', htmlspecialchars($settings->logoUrl, \ENT_QUOTES)),
                'help_html' => true,
                'label_attr' => ['class' => 'visually-hidden'],
                'section' => 'logo',
            ]);
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $sections = SiteTextsFields::sections($this->schema);
        $resolver->setDefaults([
            'data_class' => SiteSettingsResource::class,
            'sections' => ['identity' => ['label' => 'site.section.identity']] + $sections['main']
                + ['logo' => ['label' => 'site.section.logo', 'column' => 'side']] + $sections['side'],
        ]);
    }
}
