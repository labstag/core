<?php

declare(strict_types=1);

namespace Labstag\MessageHandler;

use Labstag\Entity\Season;
use Labstag\Message\SeasonBackdropMessage;
use Labstag\Repository\SeasonRepository;
use Labstag\Service\Imdb\SeasonService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class SeasonBackdropMessageHandler
{
    public function __construct(
        private SeasonService $seasonService,
        private SeasonRepository $seasonRepository,
    ) {
    }

    public function __invoke(SeasonBackdropMessage $seasonBackdropMessage): void
    {
        $seasonId = $seasonBackdropMessage->getSeason();

        $season = $this->seasonRepository->find($seasonId);
        if (!$season instanceof Season) {
            return;
        }

        $this->seasonService->updateBackdrop($season);
        $this->seasonRepository->save($season);
    }
}