<?php

namespace Labstag\Service\Imdb\Movie;

use Labstag\Api\TheMovieDbApi;
use Labstag\Entity\Movie;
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
    public function updateImageBackdrop(Movie $movie, array $details): bool
    {
        $backdrop = $this->theMovieDbApi->images()->getBackdropUrl($details['tmdb']['backdrop_path'] ?? '');
        if (is_null($backdrop)) {
            return false;
        }

        return $this->fileUploadService->setUploadedFile($backdrop, $movie, 'backdropFile');
    }

    /**
     * @param array<string, mixed> $details
     */
    public function updateImagePoster(Movie $movie, array $details): bool
    {
        $poster = $this->theMovieDbApi->images()->getPosterUrl($details['tmdb']['poster_path'] ?? '');
        if (is_null($poster)) {
            return false;
        }

        return $this->fileUploadService->setUploadedFile($poster, $movie, 'posterFile');
    }
}
