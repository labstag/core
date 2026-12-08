<?php

namespace Labstag\MessageHandler;

use Labstag\Message\EpisodeMessage;
use Labstag\Message\UpdateEpisodeMessage;
use Labstag\Repository\EpisodeRepository;
use Labstag\Service\MessageDispatcherService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class UpdateEpisodeMessageHandler
{
    public function __construct(
        private MessageDispatcherService $messageDispatcherService,
        private EpisodeRepository $episodeRepository,
    )
    {
    }

    public function __invoke(UpdateEpisodeMessage $updateEpisodeMessage): void
    {
        unset($updateEpisodeMessage);
        $episodeIds = $this->episodeRepository->findIncomplete();
        foreach ($episodeIds as $episodeId) {
            $this->messageDispatcherService->dispatch(new EpisodeMessage((string) $episodeId));
        }
    }
}
