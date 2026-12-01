<?php

namespace Labstag\Naming;

use Labstag\Entity\Chapter;
use Labstag\Entity\Episode;
use Labstag\Entity\Season;
use Labstag\Entity\Serie;
use Labstag\Entity\Story;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Throwable;
use Vich\UploaderBundle\Exception\NameGenerationException;
use Vich\UploaderBundle\Mapping\PropertyMappingInterface;
use Vich\UploaderBundle\Naming\ConfigurableInterface;
use Vich\UploaderBundle\Naming\NamerInterface;
use Vich\UploaderBundle\Naming\Polyfill\FileExtensionTrait;

/**
 * @implements NamerInterface<object>
 */
final class SlugSuffixNamer implements NamerInterface, ConfigurableInterface
{
    use FileExtensionTrait;

    private bool $keepExtension = false;

    private string $property = 'slug';

    /**
     * @param array<string, mixed> $options
     */
    public function configure(array $options): void
    {
        $this->keepExtension = isset($options['keep_extension']) ? (bool) $options['keep_extension'] : $this->keepExtension;
        if (isset($options['property'])) {
            $this->property = (string) $options['property'];
        }
    }

    /**
     * @param object|array<string, mixed> $object
     */
    public function name(object|array $object, PropertyMappingInterface $mapping): string
    {
        $file     = $mapping->getFile($object);
        $accessor = PropertyAccess::createPropertyAccessor();

        $base = $this->buildBaseName($object, $accessor);

        // Entités à fichier unique : pas de suffixe
        if ($object instanceof Chapter || $object instanceof Episode) {
            $name = $base;
        } else {
            $fileProperty = $mapping->getFilePropertyName();
            $suffix       = str_starts_with($fileProperty, 'backdrop') ? 'backdrop' : 'poster';
            $name         = $base . '-' . $suffix;
        }

        if ($extension = $this->getExtensionWithOption($file, $this->keepExtension)) {
            $name = sprintf('%s.%s', $name, $extension);
        }

        return $name;
    }

    /**
     * @param object|array<string, mixed> $object
     */
    private function buildBaseName(object|array $object, PropertyAccessor $accessor): string // phpcs:ignore Generic.Metrics.CyclomaticComplexity
    {
        if ($object instanceof Serie) {
            return (string) $accessor->getValue($object, 'slug');
        }

        if ($object instanceof Season) {
            $serie      = $object->getRefserie();
            $serieSlug  = $serie instanceof Serie ? (string) $accessor->getValue($serie, 'slug') : '';
            $seasonSlug = (string) $accessor->getValue($object, 'slug');

            return trim($serieSlug . '-' . $seasonSlug, '-');
        }

        if ($object instanceof Episode) {
            $season     = $object->getRefseason();
            $serie      = $season?->getRefserie();
            $serieSlug  = $serie instanceof Serie ? (string) $accessor->getValue($serie, 'slug') : '';
            $seasonSlug = $season instanceof Season ? (string) $accessor->getValue($season, 'slug') : '';
            $number     = (string) $accessor->getValue($object, 'number');

            return trim($serieSlug . '-' . $seasonSlug . '-' . $number, '-');
        }

        if ($object instanceof Chapter) {
            $story       = $object->getRefstory();
            $storySlug   = $story instanceof Story ? (string) $accessor->getValue($story, 'slug') : '';
            $chapterSlug = (string) $accessor->getValue($object, 'slug');

            return trim($storySlug . '-' . $chapterSlug, '-');
        }

        // fallback: configured property
        try {
            $value = $accessor->getValue($object, $this->property);
        } catch (Throwable $throwable) {
            throw new NameGenerationException('File name could not be generated: property ' . $this->property . ' does not exist.', 0, $throwable);
        }

        if (null === $value || '' === $value) {
            throw new NameGenerationException('File name could not be generated: property ' . $this->property . ' is empty.');
        }

        return (string) $value;
    }
}
