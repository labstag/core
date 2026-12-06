<?php

namespace Labstag\Service\Imdb;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Labstag\Api\TheMovieDbApi;
use Labstag\Entity\Episode;
use Labstag\Entity\Season;
use Labstag\Message\EpisodeMessage;
use Labstag\Repository\EpisodeRepository;
use Labstag\Service\File\FileUploadService;
use Labstag\Service\MessageDispatcherService;

class EpisodeService
{
    public function __construct(
        private FileUploadService $fileUploadService,
        private EpisodeRepository $episodeRepository,
        private TheMovieDbApi $theMovieDbApi,
        private EntityManagerInterface $entityManager,
        private PersonService $personService,
        private MessageDispatcherService $messageDispatcherService,
    )
    {
    }

    public function delete(Episode $episode): void
    {
        $this->episodeRepository->delete($episode);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function getEpisode(Season $season, array $data): Episode
    {
        $filters = $this->entityManager->getFilters();
        if ($filters->has('softdeleteable') && $filters->isEnabled('softdeleteable')) {
            $filters->disable('softdeleteable');
        }

        $episodes = $this->episodeRepository->findBy(
            [
                'refseason' => $season,
                'number'    => $data['episode_number'],
            ]
        );

        if (0 === count($episodes)) {
            $episode = new Episode();
            $episode->setEnable(true);
            $episode->setRefseason($season);
            $episode->setTitle($data['name']);
            $episode->setNumber($data['episode_number']);
            $this->episodeRepository->save($episode);
            $this->messageDispatcherService->dispatch(new EpisodeMessage($episode->getId()));

            return $episode;
        }

        $selectEpisode = null;
        foreach ($episodes as $position => $episode) {
            if (0 != $position) {
                $this->episodeRepository->delete($episode);
                continue;
            }

            if (null != $episode->getDeletedAt()) {
                $episode->setDeletedAt();
            }

            $selectEpisode = $episode;
        }

        if (is_null($selectEpisode)) {
            $episode = new Episode();
            $episode->setEnable(true);
            $episode->setRefseason($season);
            $episode->setTitle($data['name']);
            $episode->setNumber($data['episode_number']);
            $this->episodeRepository->save($episode);

            $selectEpisode = $episode;
        }

        $this->episodeRepository->save($selectEpisode);
        if (is_null($selectEpisode->getAirDate()) || '' === (string) $selectEpisode->getImg()) {
            $this->messageDispatcherService->dispatch(new EpisodeMessage($selectEpisode->getId()));
        }

        return $selectEpisode;
    }

    /**
     * @param array<int, array<string, mixed>> $episodeData
     *
     * @return array<int, Episode>
     */
    public function getEpisodes(array $episodeData, Season $season): array
    {
        $old = $this->episodeRepository->findBy(
            ['refseason' => $season],
            ['number' => 'ASC']
        );

        $episodes = [];
        foreach ($episodeData as $data) {
            $episode           = $this->getEpisode($season, $data);
            $number            = $data['episode_number'];
            $episodes[$number] = $episode;
        }

        foreach ($old as $episode) {
            $number = $episode->getNumber();
            if (!isset($episodes[$number])) {
                $this->episodeRepository->delete($episode);
            }
        }

        return $episodes;

    }

    public function update(Episode $episode): bool
    {
        $details = $this->theMovieDbApi->getDetailsEpisode($episode);
        if (!isset($details['tmdb']) || is_null($details['tmdb'])) {
            $this->delete($episode);

            return false;
        }

        $statuses = [
            $this->updateEpisode($episode, $details),
            $this->updateCredits($episode, $details),
            $this->updateImage($episode, $details),
        ];

        return in_array(true, $statuses, true);
    }

    /**
     * @param array<string, mixed> $details
     */
    private function updateCredits(Episode $episode, array $details): bool
    {
        $casting = $this->personService->getCasting($details);

        $episode->setCasting($casting);

        return true;
    }

    /**
     * @param array<string, mixed> $details
     */
    private function updateEpisode(Episode $episode, array $details): bool
    {
        $episode->setOverview($details['tmdb']['overview']);
        $episode->setTmdb($details['tmdb']['id']);
        $episode->setTitle($details['tmdb']['name']);

        $voteAverage = (float) ($details['tmdb']['vote_average'] ?? 0);
        $episode->setVoteAverage($voteAverage);
        $episode->setVoteCount($details['tmdb']['vote_count']);
        $episode->setRuntime($details['tmdb']['runtime']);

        $airDate = (is_null($details['tmdb']['air_date']) || empty($details['tmdb']['air_date'])) ? null : new DateTime(
            $details['tmdb']['air_date']
        );
        $episode->setAirDate($airDate);

        return true;
    }

    /**
     * @param array<string, mixed> $details
     */
    private function updateImage(Episode $episode, array $details): bool
    {
        $poster = $this->theMovieDbApi->images()->getStillUrl($details['tmdb']['still_path'] ?? '');
        if (is_null($poster)) {
            return false;
        }

        return $this->fileUploadService->setUploadedFile($poster, $episode, 'imgFile');
    }
}
