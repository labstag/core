<?php

/*
 * This file is part of the Doctrine Behavioral Extensions package.
 * (c) Gediminas Morkevicius <gediminas.morkevicius@gmail.com> http://www.gediminasm.org
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Labstag\SlugHandler;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\UnitOfWork;
use Doctrine\Persistence\Mapping\ClassMetadata;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Persistence\Proxy;
use Gedmo\Exception\InvalidMappingException;
use Gedmo\Sluggable\Handler\SlugHandlerWithUniqueCallbackInterface;
use Gedmo\Sluggable\Mapping\Event\SluggableAdapter;
use Gedmo\Sluggable\SluggableListener;
use Gedmo\Tool\Wrapper\AbstractWrapper;
use Labstag\Enum\PageEnum;
use Symfony\Component\String\Slugger\AsciiSlugger;
use function Symfony\Component\String\u;

/**
 * Sluggable handler which slugs all parent nodes
 * recursively and synchronizes on updates. For instance
 * category tree slug could look like "food/fruits/apples".
 * @final since gedmo/doctrine-extensions 3.11
 */
class PageSlugHandler implements SlugHandlerWithUniqueCallbackInterface
{
    public const SEPARATOR = '/';

    /**
     * @var ObjectManager
     */
    protected $objectManager;

    /**
     * True if node is being inserted.
     */
    private bool $isInsert = false;

    /**
     * Transliterated parent slug.
     */
    private string $parentSlug = '';

    private string $prefix = '';

    private string $suffix = '';

    /**
     * Used path separator.
     */
    private string $usedPathSeparator = self::SEPARATOR;

    public function __construct(
        protected SluggableListener $sluggable,
    )
    {
    }

    public function beforeMakingUnique(SluggableAdapter $sluggableAdapter, array &$config, $object, &$slug): void
    {
        unset($sluggableAdapter);
        $slug = $this->transliterate($slug, $config['separator'], $object);
    }

    public function handlesUrlization(): bool
    {
        return false;
    }

    public function onChangeDecision(
        SluggableAdapter $sluggableAdapter,
        array &$config,
        $object,
        &$slug,
        &$needToChangeSlug,
    ): void
    {
        $this->objectManager       = $sluggableAdapter->getObjectManager();
        /** @var EntityManagerInterface $objectManager */
        $objectManager             = $this->objectManager;
        $this->isInsert            = $objectManager->getUnitOfWork()->isScheduledForInsert($object);
        $options                   = $config['handlers'][static::class];

        $this->usedPathSeparator = $options['separator'] ?? self::SEPARATOR;
        $this->prefix            = $options['prefix'] ?? '';
        $this->suffix            = $options['suffix'] ?? '';

        if (!$this->isInsert && !$needToChangeSlug) {
            $changeSet = $sluggableAdapter->getObjectChangeSet($objectManager->getUnitOfWork(), $object);
            if (isset($changeSet[$options['parentRelationField']])) {
                $needToChangeSlug = true;
            }
        }

        if ($needToChangeSlug || $this->isInsert) {
            return;
        }

        $wrapper        = AbstractWrapper::wrap($object, $this->objectManager);
        $parent         = $wrapper->getPropertyValue($options['parentRelationField']);
        $expectedPrefix = '';
        if ($parent) {
            $parent         = AbstractWrapper::wrap($parent, $this->objectManager);
            $expectedPrefix = (string) ($parent->getPropertyValue($config['slug']) ?? '');
            if ('' !== $expectedPrefix && isset($options['suffix'])) {
                $expectedPrefix = u($expectedPrefix)->trimSuffix($options['suffix'])->toString();
            }
        }

        if ('' === $expectedPrefix) {
            return;
        }

        $current = (string) ($wrapper->getPropertyValue($config['slug']) ?? $slug ?? '');
        if (!str_starts_with($current, $expectedPrefix . $this->usedPathSeparator)) {
            $needToChangeSlug = true;
        }
    }

    public function onSlugCompletion(SluggableAdapter $sluggableAdapter, array &$config, $object, &$slug): void
    {
        if (PageEnum::HOME->value == $object->getType()) {
            $this->setHome($sluggableAdapter, $object);
            $slug = '';
        }

        if ($this->isInsert) {
            return;
        }

        $wrapper                          = AbstractWrapper::wrap($object, $this->objectManager);
        $classMetadata                    = $wrapper->getMetadata();
        $target                           = $wrapper->getPropertyValue($config['slug']);
        $config['pathSeparator']          = $this->usedPathSeparator;
        $sluggableAdapter->replaceRelative($object, $config, $target . $config['pathSeparator'], $slug);
        /** @var EntityManagerInterface $objectManager */
        $objectManager = $this->objectManager;
        $uow           = $objectManager->getUnitOfWork();
        // update in memory objects
        foreach ($uow->getIdentityMap() as $className => $objects) {
            // for inheritance mapped classes, only root is always in the identity map
            if ($className !== $wrapper->getRootObjectName()) {
                continue;
            }

            $this->otherObjects($sluggableAdapter, $objects, $classMetadata, $config, $target, $slug, $uow);
        }
    }

    public function postSlugBuild(SluggableAdapter $sluggableAdapter, array &$config, $object, &$slug): void
    {
        $options          = $config['handlers'][static::class];
        $this->parentSlug = '';

        $wrapper = AbstractWrapper::wrap($object, $this->objectManager);
        $parent  = $wrapper->getPropertyValue($options['parentRelationField']);
        if ($parent) {
            $parent           = AbstractWrapper::wrap($parent, $this->objectManager);
            $this->parentSlug = (string) ($parent->getPropertyValue($config['slug']) ?? '');
            // if needed, remove suffix from parentSlug, so we can use it to prepend it to our slug
            if (isset($options['suffix'])) {
                $this->parentSlug = u($this->parentSlug)->trimSuffix($options['suffix'])->toString();
            }
        }
    }

    /**
     * Transliterates the slug and prefixes the slug
     * by collection of parent slugs.
     * @param string $separator
     * @param object $object
     */
    public function transliterate(?string $text, $separator, $object): string
    {
        unset($separator, $object);
        $slug = ($text ?? '') . $this->suffix;
        if (0 !== strlen($this->parentSlug)) {
            $prefix = $this->parentSlug . $this->usedPathSeparator;
            if (str_starts_with($slug, $prefix)) {
                return $slug;
            }

            return $prefix . $slug;
        }

        return $this->prefix . $slug;
    }

    public static function validate(array $options, ClassMetadata $meta): void
    {
        if (!$meta->isSingleValuedAssociation($options['parentRelationField'])) {
            throw new InvalidMappingException(
                sprintf(
                    'Unable to find tree parent slug relation through field - [%s] in class - %s',
                    $options['parentRelationField'],
                    $meta->getName()
                )
            );
        }
    }

    /**
     * @param iterable<mixed> $objects
     * @param ClassMetadata $meta
     * @param array<mixed> $config
     * @param mixed $target
     * @param mixed $slug
     * @param UnitOfWork $uow
     */
    private function otherObjects(
        SluggableAdapter $sluggableAdapter,
        $objects,
        $meta,
        array $config,
        $target,
        &$slug,
        $uow,
    ): void
    {
        foreach ($objects as $object) {
            // Remove the check against `method_exists()` in the next major release.
            if (($object instanceof Proxy || method_exists(
                $object,
                '__isInitialized'
            )) && !$object->__isInitialized()
            ) {
                continue;
            }

            /** @var \Doctrine\ORM\Mapping\ClassMetadata $ormMeta */
            $ormMeta    = $meta;
            $objectSlug = (string) $ormMeta->getFieldValue($object, $config['slug']);
            if (preg_match(sprintf('@^%s%s@smi', $target, $config['pathSeparator']), $objectSlug)) {
                $objectSlug = str_replace($target, $slug, $objectSlug);
                $ormMeta->setFieldValue($object, $config['slug'], $objectSlug);
                $sluggableAdapter->setOriginalObjectProperty($uow, $object, $config['slug'], $objectSlug);
            }
        }
    }

    /**
     * @param object $object
     */
    private function setHome(SluggableAdapter $sluggableAdapter, $object): void
    {
        $objectManager    = $sluggableAdapter->getObjectManager();
        /** @var \Doctrine\ORM\Mapping\ClassMetadata $classMetadata */
        $classMetadata    = $objectManager->getClassMetadata($object::class);
        $objectRepository = $objectManager->getRepository($classMetadata->getName());

        $existingPages = $objectRepository->findBy(
            [
                'type' => $object->getType(),
            ]
        );

        $asciiSlugger = new AsciiSlugger();
        foreach ($existingPages as $existingPage) {
            if ($existingPage === $object) {
                continue;
            }

            $existingPage->setType(PageEnum::PAGE->value);
            $existingPage->setSlug((string) $asciiSlugger->slug((string) $existingPage->getTitle())->lower());
            $objectManager->persist($existingPage);
        }
    }
}
