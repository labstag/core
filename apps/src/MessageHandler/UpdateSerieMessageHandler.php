<?php

namespace Labstag\MessageHandler;

use Labstag\Message\SerieMessage;
use Labstag\Message\UpdateSerieMessage;
use Labstag\Repository\SerieRepository;
use Labstag\Service\MessageDispatcherService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class UpdateSerieMessageHandler
{
    public function __construct(
        private MessageDispatcherService $messageDispatcherService,
        private SerieRepository $serieRepository,
    )
    {
    }

    public function __invoke(UpdateSerieMessage $updateSerieMessage): void
    {
        unset($updateSerieMessage);
        foreach ($this->serieRepository->getIdsInProduction() as $id) {
            $this->messageDispatcherService->dispatch(new SerieMessage((string) $id));
        }
    }
}
