<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSiteBundle\Infrastructure\Symfony\Form;

use AlexandreBulete\DddSiteBundle\Infrastructure\Config\ConfiguredSiteSchema;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The fields the site declares (`ddd_site.texts`, `ddd_site.fields`), in
 * the sections it declares: in the site settings, and for the texts in the
 * words of another language. Form names are prefixed, so that a text may be
 * called like a built-in field.
 */
final class SiteTextsFields
{
    /**
     * @template T
     *
     * @param FormBuilderInterface<T> $builder
     */
    public static function addTexts(FormBuilderInterface $builder, ConfiguredSiteSchema $schema): void
    {
        foreach ($schema->texts() as $name => $text) {
            $builder->add('text_' . $name, $text['rows'] > 1 ? TextareaType::class : TextType::class, [
                'property_path' => sprintf('texts[%s]', $name),
                'label' => $text['label'],
                'help' => $text['help'],
                'required' => false,
                'empty_data' => '',
                'attr' => $text['rows'] > 1 ? ['rows' => $text['rows']] : [],
                'constraints' => [new Assert\Length(max: $text['max'])],
                'section' => $text['section'],
            ]);
        }
    }

    /**
     * @template T
     *
     * @param FormBuilderInterface<T> $builder
     */
    public static function addFields(FormBuilderInterface $builder, ConfiguredSiteSchema $schema): void
    {
        foreach ($schema->fields() as $name => $field) {
            $builder->add('field_' . $name, ConfiguredSiteSchema::URL === $field['type'] ? UrlType::class : TextType::class, [
                'property_path' => sprintf('fields[%s]', $name),
                'label' => $field['label'],
                'help' => $field['help'],
                'required' => false,
                'attr' => ConfiguredSiteSchema::INTEGER === $field['type'] ? ['inputmode' => 'numeric'] : [],
                'section' => $field['section'],
            ] + (ConfiguredSiteSchema::URL === $field['type'] ? ['default_protocol' => 'https'] : []));
        }
    }

    /**
     * The sections of the texts, by column, in the order declared.
     *
     * @return array{main: array<string, array<string, string>>, side: array<string, array<string, string>>}
     */
    public static function sections(ConfiguredSiteSchema $schema, bool $withFields = true): array
    {
        $used = [];
        foreach ($schema->texts() as $text) {
            $used[$text['section']] = true;
        }
        if ($withFields) {
            foreach ($schema->fields() as $field) {
                $used[$field['section']] = true;
            }
        }

        $sections = ['main' => [], 'side' => []];
        foreach ($schema->sections() as $name => $section) {
            if (!isset($used[$name])) {
                continue;
            }
            $sections['side' === $section['column'] ? 'side' : 'main'][$name] = array_filter([
                'label' => $section['label'],
                'help' => $section['help'],
                'column' => 'side' === $section['column'] ? 'side' : null,
            ], static fn (?string $value): bool => null !== $value);
        }

        return $sections;
    }
}
