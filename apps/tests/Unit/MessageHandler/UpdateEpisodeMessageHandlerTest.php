<?php

declare(strict_types=1);

namespace Labstag\Tests\Unit\MessageHandler;

use Labstag\Message\EpisodeMessage;
use Labstag\Message\UpdateEpisodeMessage;
use Labstag\MessageHandler\UpdateEpisodeMessageHandler;
use Labstag\Repository\EpisodeRepository;
use Labstag\Service\MessageDispatcherService;
use PHPUnit\Framework\TestCase;

final class UpdateEpisodeMessageHandlerTest extends TestCase
{
    public function testDispatchesEpisodeMessageForEachIncompleteEpisode(): void
    {
        $episodeRepository = $this->createMock(EpisodeRepository::class);
        $episodeRepository->expects($this->once())->method('findIncomplete')->willReturn(['ep-1', 'ep-2']);

        $dispatched               = [];
        $messageDispatcherService = $this->createMock(MessageDispatcherService::class);
        $messageDispatcherService->expects($this->exactly(2))->method('dispatch')->willReturnCallback(
            static function (object $message) use (&$dispatched): void {
                $dispatched[] = $message;
            }
        );

        $handler = new UpdateEpisodeMessageHandler($messageDispatcherService, $episodeRepository);
        $handler(new UpdateEpisodeMessage());

        $this->assertCount(2, $dispatched);
        $this->assertInstanceOf(EpisodeMessage::class, $dispatched[0]);
        $this->assertInstanceOf(EpisodeMessage::class, $dispatched[1]);
        $this->assertSame('ep-1', $dispatched[0]->getEpisode());
        $this->assertSame('ep-2', $dispatched[1]->getEpisode());
    }

    public function testDispatchesNothingWhenNoIncompleteEpisode(): void
    {
        $episodeRepository = $this->createMock(EpisodeRepository::class);
        $episodeRepository->expects($this->once())->method('findIncomplete')->willReturn([]);

        $messageDispatcherService = $this->createMock(MessageDispatcherService::class);
        $messageDispatcherService->expects($this->never())->method('dispatch');

        $handler = new UpdateEpisodeMessageHandler($messageDispatcherService, $episodeRepository);
        $handler(new UpdateEpisodeMessage());
    }
}
