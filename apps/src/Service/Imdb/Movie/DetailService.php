<?php

namespace Labstag\Service\Imdb\Movie;

use DateTime;
use Labstag\Entity\Movie;
use Labstag\Repository\MovieRepository;
use Labstag\Service\VideoService;

class DetailService
{
    public function __construct(
        private VideoService $videoService,
        private MovieRepository $movieRepository,
    )
    {
    }

    /**
     * @param array<string, mixed> $details
     */
    public function setCertification(Movie $movie, array $details): void
    {
        if (!isset($details['release_dates']['results']) || 0 === count($details['release_dates']['results'])) {
            return;
        }

        foreach ($details['release_dates']['results'] as $result) {
            if ('FR' != $result['iso_3166_1']) {
                continue;
            }

            foreach ($result['release_dates'] as $release) {
                if ('' === (string) $release['certification']) {
                    continue;
                }

                $movie->setCertification((string) $release['certification']);

                return;
            }
        }
    }

    /**
     * @param array<string, mixed> $details
     */
    public function updateMovie(Movie $movie, array $details): bool // phpcs:ignore Generic.Metrics.CyclomaticComplexity
    {
        if (!isset($details['tmdb'])) {
            return false;
        }

        $adult = isset($details['tmdb']['adult']) && (bool) $details['tmdb']['adult'];
        $movie->setAdult($adult);
        $movie->setTitle((string) ($details['tmdb']['title'] ?? $details['tmdb']['name'] ?? ''));

        $voteAverage = (float) ($details['tmdb']['vote_average'] ?? 0);
        $voteCount   = (int) ($details['tmdb']['vote_count'] ?? 0);

        $movie->setEvaluation($voteAverage);
        $movie->setVotes($voteCount);

        $movie->setCountries($details['tmdb']['origin_country']);

        $citation = (string) ($details['tmdb']['tagline'] ?? '');
        if ('' !== $citation) {
            $movie->setCitation($citation);
        }

        $description = (string) ($details['tmdb']['overview'] ?? '');
        if ('' !== $description) {
            $movie->setDescription($description);
        }

        if (isset($details['tmdb']['release_date']) && '' !== $details['tmdb']['release_date']) {
            $movie->setReleaseDate(new DateTime($details['tmdb']['release_date']));
        }

        $movie->setTmdb((string) $details['tmdb']['id']);

        if (isset($details['tmdb']['runtime'])) {
            $movie->setDuration((int) $details['tmdb']['runtime']);
        }

        return true;
    }

    /**
     * @param array<string, mixed> $details
     */
    public function updateOther(Movie $movie, array $details): bool
    {
        if (!isset($details['other']) || is_null($details['other'])) {
            return false;
        }

        $imdbId = $details['other']['imdb_id'] ?? null;
        if (empty($imdbId)) {
            return false;
        }

        $existing = $this->movieRepository->findOneBy(
            [
                'imdb' => (string) $imdbId,
            ]
        );
        if ($existing instanceof Movie && $existing->getId() !== $movie->getId()) {
            return false;
        }

        $movie->setImdb((string) $imdbId);

        return true;
    }

    /**
     * @param array<string, mixed> $details
     */
    public function updateTrailer(Movie $movie, array $details): bool
    {
        $find  = false;
        $video = $this->videoService->getTrailer($details['videos']);
        if (!is_null($video)) {
            $movie->setTrailer($video);
            $find = true;
        }

        return $find;
    }
}
