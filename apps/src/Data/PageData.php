<?php

namespace Labstag\Data;

use Labstag\Entity\Page;
use Labstag\Shortcode\PageTitleShortcode;
use Labstag\Shortcode\PageUrlShortcode;
use Override;

class PageData extends HomeData implements DataInterface
{
    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function generateSlug(object $entity): array
    {
        $slug = parent::generateSlug($entity);
        $slug['slug'] .= $entity->getSlug();

        return $slug;
    }

    /**
     * @return array<string, mixed>
     */
    public function generateSlugPage(object $entity): array
    {
        $slug = parent::generateSlug($entity);
        $slug['slug'] .= $entity->getSlug();

        return $slug;
    }

    public function getDefaultImage(object $entity): ?string
    {
        return $entity->getImg();
    }

    #[Override]
    public function getEntity(?string $slug): ?object
    {
        return $this->getEntityBySlugPage($slug);
    }

    /**
     * @return list<class-string>
     */
    #[Override]
    public function getShortCodes(): array
    {
        return [
            PageTitleShortcode::class,
            PageUrlShortcode::class,
        ];
    }

    #[Override]
    public function getTitle(?object $entity): string
    {
        return $entity->getTitle();
    }

    public function getTitleMeta(object $entity): string
    {
        return $this->getTitle($entity);
    }

    #[Override]
    public function match(?string $slug): bool
    {
        $page = $this->getEntityBySlugPage($slug);

        return $page instanceof Page;
    }

    #[Override]
    public function placeholder(): string
    {
        $placeholder = $this->globalPlaceholder('page');
        if ('' !== $placeholder) {
            return $placeholder;
        }

        return $this->configPlaceholder();
    }

    #[Override]
    public function supportsAsset(object $entity): bool
    {
        return $entity instanceof Page;
    }

    #[Override]
    public function supportsData(object $entity): bool
    {
        return $entity instanceof Page;
    }

    #[Override]
    public function supportsShortcode(string $className): bool
    {
        return Page::class === $className;
    }

    protected function generateShortcode1(string $id): string
    {
        return sprintf('[%s:%s]', 'pageurl', $id);
    }

    protected function getEntityBySlugPage(?string $slug): ?object
    {
        return $this->entityManager->getRepository(Page::class)->findOneBy(
            ['slug' => $slug]
        );
    }
}
