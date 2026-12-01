<?php

namespace Labstag\Service\Imdb\Serie;

use Labstag\Entity\Serie;
use Labstag\Entity\SerieCategory;
use Labstag\Service\CategoryService as BaseCategoryService;

class CategoryService
{
    public function __construct(
        private BaseCategoryService $baseCategoryService,
    )
    {
    }

    public function updateCategory(Serie $serie, array $details): bool
    {
        if (!isset($details['tmdb']['genres']) || 0 === count($details['tmdb']['genres'])) {
            return false;
        }

        foreach ($serie->getCategories() as $category) {
            $serie->removeCategory($category);
        }

        foreach ($details['tmdb']['genres'] as $genre) {
            $title    = trim((string) $genre['name']);
            $category = $this->baseCategoryService->getType($title, SerieCategory::class);
            assert($category instanceof SerieCategory);

            $serie->addCategory($category);
        }

        return true;
    }
}
