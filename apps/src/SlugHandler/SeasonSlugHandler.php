<?php

namespace Labstag\SlugHandler;

use Doctrine\Persistence\Mapping\ClassMetadata;
use Gedmo\Sluggable\Handler\SlugHandlerInterface;
use Gedmo\Sluggable\Mapping\Event\SluggableAdapter;
use Gedmo\Sluggable\SluggableListener;
use Symfony\Component\String\Slugger\AsciiSlugger;

class SeasonSlugHandler implements SlugHandlerInterface
{
    public function __construct(
        SluggableListener $sluggable,
    )
    {
        unset($sluggable);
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
        unset($sluggableAdapter, $config, $object, $slug);
        $needToChangeSlug = true;
    }

    public function onSlugCompletion(SluggableAdapter $sluggableAdapter, array &$config, $object, &$slug): void
    {
        unset($config);
        $sluggableAdapter->getObjectManager();

        $asciiSlugger = new AsciiSlugger();
        $slug         = (string) $asciiSlugger->slug((string) $object->getTitle())->lower();
    }

    public function postSlugBuild(SluggableAdapter $sluggableAdapter, array &$config, $object, &$slug): void
    {
        unset($sluggableAdapter, $config, $object, $slug);
    }

    public static function validate(array $options, ClassMetadata $meta): void
    {
        unset($options, $meta);
    }
}
