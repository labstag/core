<?php

namespace Labstag\MessageHandler;

use Labstag\Message\StoryAllMessage;
use Labstag\Message\StoryMessage;
use Labstag\Repository\StoryRepository;
use Labstag\Service\MessageDispatcherService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class StoryAllMessageHandler
{
    public function __construct(
        private MessageDispatcherService $messageDispatcherService,
        private StoryRepository $storyRepository,
    )
    {
    }

    public function __invoke(StoryAllMessage $storyAllMessage): void
    {
        unset($storyAllMessage);
        foreach ($this->storyRepository->getAllIds() as $id) {
            $this->messageDispatcherService->dispatch(new StoryMessage((string) $id));
        }
    }
}
