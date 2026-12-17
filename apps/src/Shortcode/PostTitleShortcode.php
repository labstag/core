<?php

namespace Labstag\Shortcode;

use Labstag\Entity\Post;
use Labstag\Repository\PostRepository;
use Labstag\Service\SlugService;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class PostTitleShortcode extends ShortcodeAbstract
{
    public function __construct(
        protected PostRepository $postRepository,
        protected UrlGeneratorInterface $urlGenerator,
        protected SlugService $slugService,
    )
    {
    }

    public function content(string $id): ?string
    {
        $entity = $this->postRepository->find($id);
        if (!$entity instanceof Post) {
            return null;
        }

        if (!$entity->isEnable()) {
            return null;
        }

        $params = $this->slugService->forEntity($entity);

        return $entity->getTitle();
    }

    public function generate(string $id): string
    {
        return sprintf('[%s:%s]', 'posttitle', $id);
    }

    public function getPattern(): string
    {
        return '/\[posttitle:(.*?)]/';
    }
}
