<?php

declare(strict_types=1);

namespace Labstag\MessageHandler;

use Labstag\Entity\Episode;
use Labstag\Message\EpisodeMessage;
use Labstag\Message\SeasonBackdropMessage;
use Labstag\Repository\EpisodeRepository;
use Labstag\Service\Imdb\EpisodeService;
use Labstag\Service\MessageDispatcherService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class EpisodeMessageHandler
{
    public function __construct(
        private EpisodeService $episodeService,
        private EpisodeRepository $episodeRepository,
        private MessageDispatcherService $messageDispatcherService,
    ) {
    }

    public function __invoke(EpisodeMessage $episodeMessage): void
    {
        $episodeId = $episodeMessage->getEpisode();
        $episode   = $this->episodeRepository->find($episodeId);
        if (!$episode instanceof Episode) {
            return;
        }

        $this->episodeService->update($episode);
        $this->episodeRepository->save($episode);

        $season = $episode->getRefseason();
        if (null !== $season) {
            $this->messageDispatcherService->dispatch(new SeasonBackdropMessage((string) $season->getId()));
        }
    }
}