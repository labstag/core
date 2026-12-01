<?php

namespace Labstag\Service\Imdb\Serie;

use Labstag\Api\TheMovieDbApi;
use Labstag\Entity\Serie;
use Labstag\Service\File\FileUploadService;

class ImageService
{
    public function __construct(
        private FileUploadService $fileUploadService,
        private TheMovieDbApi $theMovieDbApi,
    )
    {
    }

    /**
     * @param array<string, mixed> $details
     */
    public function updateImageBackdrop(Serie $serie, array $details): bool
    {
        $backdrop = $this->theMovieDbApi->images()->getBackdropUrl($details['tmdb']['backdrop_path'] ?? '');
        if (is_null($backdrop)) {
            return false;
        }

        return $this->fileUploadService->setUploadedFile($backdrop, $serie, 'backdropFile');
    }

    /**
     * @param array<string, mixed> $details
     */
    public function updateImagePoster(Serie $serie, array $details): bool
    {
        $poster = $this->theMovieDbApi->images()->getPosterUrl($details['tmdb']['poster_path'] ?? '');
        if (is_null($poster)) {
            return false;
        }

        return $this->fileUploadService->setUploadedFile($poster, $serie, 'posterFile');
    }
}
