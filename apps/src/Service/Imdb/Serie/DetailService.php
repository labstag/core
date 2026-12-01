<?php

namespace Labstag\Service\Imdb\Serie;

use DateTime;
use Labstag\Entity\Serie;
use Labstag\Repository\SerieRepository;
use Labstag\Service\VideoService;

class DetailService
{
    public function __construct(
        private VideoService $videoService,
        private SerieRepository $serieRepository,
    )
    {
    }

    /**
     * @param array<mixed> $details
     */
    public function setCertification(Serie $serie, array $details): void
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

                $serie->setCertification((string) $release['certification']);

                return;
            }
        }
    }

    /**
     * @param array<mixed> $details
     */
    public function setCitation(Serie $serie, array $details): bool
    {
        $tagline = (string) $details['tmdb']['tagline'];
        if ('' !== $tagline && '0' !== $tagline) {
            $serie->setCitation($tagline);
        }

        return true;
    }

    /**
     * @param array<mixed> $details
     */
    public function setDescription(Serie $serie, array $details): bool
    {
        $overview = (string) $details['tmdb']['overview'];
        if ('' !== $overview && '0' !== $overview) {
            $serie->setDescription($overview);
        }

        return true;
    }

    /**
     * @param array<mixed> $details
     */
    public function setLastreleaseDate(Serie $serie, array $details): bool
    {
        $lastReleaseDate = (is_null($details['tmdb']['last_air_date']) || empty($details['tmdb']['last_air_date'])) ? null : new DateTime($details['tmdb']['last_air_date']);
        $serie->setLastreleaseDate($lastReleaseDate);

        return true;
    }

    /**
     * @param array<mixed> $details
     */
    public function setReleaseDate(Serie $serie, array $details): bool
    {
        $releaseDate = (is_null($details['tmdb']['first_air_date']) || empty($details['tmdb']['first_air_date'])) ? null : new DateTime($details['tmdb']['first_air_date']);
        $serie->setReleaseDate($releaseDate);

        return true;
    }

    /**
     * @param array<mixed> $details
     */
    public function updateOther(Serie $serie, array $details): bool
    {
        if (!isset($details['other']) || is_null($details['other'])) {
            return false;
        }

        $imdbId = $details['other']['imdb_id'] ?? null;
        if (empty($imdbId)) {
            return false;
        }

        $existing = $this->serieRepository->findOneBy(
            [
                'imdb' => (string) $imdbId,
            ]
        );
        if ($existing instanceof Serie && $existing->getId() !== $serie->getId()) {
            return false;
        }

        $serie->setImdb((string) $imdbId);

        return true;
    }

    /**
     * @param array<mixed> $details
     */
    public function updateSerie(Serie $serie, array $details): bool
    {
        if (!isset($details['tmdb'])) {
            return false;
        }

        $serie->setInProduction((bool) $details['tmdb']['in_production']);
        $adult = isset($details['tmdb']['adult']) && (bool) $details['tmdb']['adult'];
        $serie->setAdult($adult);
        $serie->setTitle((string) $details['tmdb']['name']);

        $voteAverage = (float) ($details['tmdb']['vote_average'] ?? 0);
        $voteCount   = (int) ($details['tmdb']['vote_count'] ?? 0);

        $serie->setEvaluation($voteAverage);
        $serie->setVotes($voteCount);

        $serie->setCountries($details['tmdb']['origin_country']);

        $serie->setTmdb((string) $details['tmdb']['id']);

        return true;
    }

    /**
     * @param array<mixed> $details
     */
    public function updateTrailer(Serie $serie, array $details): bool
    {
        $find  = false;
        $video = $this->videoService->getTrailer($details['videos']);
        if (!is_null($video)) {
            $serie->setTrailer($video);
            $find = true;
        }

        return $find;
    }
}
