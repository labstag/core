<?php

namespace Labstag\MessageHandler;

use Labstag\Entity\Episode;
use Labstag\Entity\Season;
use Labstag\Message\EpisodeMessage;
use Labstag\Message\SeasonBackdropMessage;
use Labstag\Repository\EpisodeRepository;
use Labstag\Service\Imdb\EpisodeService;
use Labstag\Service\MessageDispatcherService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Stamp\DeduplicateStamp;

#[AsMessageHandler]
final class EpisodeMessageHandler
{
    public function __construct(
        private EpisodeService $episodeService,
        private EpisodeRepository $episodeRepository,
        private MessageDispatcherService $messageDispatcherService,
    )
    {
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
        if ($season instanceof Season) {
            $seasonId = (string) $season->getId();
            $this->messageDispatcherService->dispatch(
                new SeasonBackdropMessage($seasonId),
                [new DeduplicateStamp('season-backdrop-' . $seasonId)]
            );
        }
    }
}
