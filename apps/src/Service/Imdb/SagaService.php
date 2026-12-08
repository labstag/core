<?php

namespace Labstag\Service\Imdb;

use Doctrine\ORM\EntityManagerInterface;
use Labstag\Api\TheMovieDbApi;
use Labstag\Entity\Saga;
use Labstag\Message\SagaMessage;
use Labstag\Repository\SagaRepository;
use Labstag\Service\File\FileUploadService;
use Labstag\Service\MessageDispatcherService;
use Psr\Log\LoggerInterface;

class SagaService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
        private MessageDispatcherService $messageDispatcherService,
        private SagaRepository $sagaRepository,
        private FileUploadService $fileUploadService,
        private TheMovieDbApi $theMovieDbApi,
    )
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function getSaga(array $data): Saga
    {
        $filters = $this->entityManager->getFilters();
        if ($filters->has('softdeleteable') && $filters->isEnabled('softdeleteable')) {
            $filters->disable('softdeleteable');
        }

        $sagas = $this->sagaRepository->findBy(
            [
                'tmdb' => $data['id'],
            ]
        );
        if (0 === count($sagas)) {
            $saga = new Saga();
            $saga->setEnable(true);
            $saga->setTitle($this->setName($data['name']));
            $saga->setTmdb($data['id']);
            $this->sagaRepository->save($saga);
            $this->messageDispatcherService->dispatch(new SagaMessage($saga->getId()));

            return $saga;
        }

        $selectSaga = null;
        $undeleted  = false;
        foreach ($sagas as $position => $saga) {
            if (0 != $position) {
                $this->sagaRepository->delete($saga);
                continue;
            }

            if (null != $saga->getDeletedAt()) {
                $undeleted = true;
                $saga->setDeletedAt();
            }

            $selectSaga = $saga;
        }

        $this->sagaRepository->save($selectSaga);
        if ($undeleted) {
            $this->messageDispatcherService->dispatch(new SagaMessage($selectSaga->getId()));
        }

        return $selectSaga;
    }

    /**
     * @return array<string, mixed>
     */
    public function getSagaForForm(): array
    {
        $data  = $this->sagaRepository->findAllByTypeMovieEnable();
        $sagas = [];
        foreach ($data as $saga) {
            $movies = $saga->getMovies();
            if (1 === count($movies)) {
                continue;
            }

            $sagas[$saga->getTitle()] = $saga->getSlug();
        }

        return $sagas;
    }

    public function update(Saga $saga): bool
    {
        $details  = $this->theMovieDbApi->getDetailsSaga($saga);
        if (!isset($details['tmdb']) || is_null($details['tmdb'])) {
            foreach ($saga->getMovies() as $movie) {
                $movie->setSaga(null);
                $this->sagaRepository->save($movie);
            }

            $this->sagaRepository->delete($saga);

            $this->logger->error('Saga not found TMDB id ' . $saga->getTmdb());

            return false;
        }

        $statuses = [
            $this->updateSaga($saga, $details),
            $this->updateImagePoster($saga, $details),
            $this->updateImageBackdrop($saga, $details),
        ];

        return in_array(true, $statuses, true);
    }

    private function setName(string $name): string
    {
        $name = trim(str_replace('- Saga', '', $name));

        return trim(str_replace('- Saga', '', $name));
    }

    /**
     * @param array<string, mixed> $data
     */
    private function updateImageBackdrop(Saga $saga, array $data): bool
    {
        $backdrop = $this->theMovieDbApi->images()->getBackdropUrl($data['tmdb']['backdrop_path'] ?? '');
        if (is_null($backdrop)) {
            return false;
        }

        $this->fileUploadService->setUploadedFile($backdrop, $saga, 'backdropFile');

        return true;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function updateImagePoster(Saga $saga, array $data): bool
    {
        $poster = $this->theMovieDbApi->images()->getPosterUrl($data['tmdb']['poster_path'] ?? '');
        if (is_null($poster)) {
            return false;
        }

        $this->fileUploadService->setUploadedFile($poster, $saga, 'posterFile');

        return true;
    }

    /**
     * @param array<string, mixed> $details
     */
    private function updateSaga(Saga $saga, array $details): bool
    {
        $saga->setTitle($this->setName($details['tmdb']['name']));
        $saga->setDescription($details['tmdb']['overview']);

        return true;
    }
}
