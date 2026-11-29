<?php

declare(strict_types=1);

namespace Labstag\MessageHandler;

use Labstag\Message\FileDeleteMessage;
use Labstag\Service\FileDeleteService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class FileDeleteMessageHandler
{
    public function __construct(
        private FileDeleteService $fileDeleteService,
    )
    {
    }

    public function __invoke(FileDeleteMessage $fileDeleteMessage): void
    {
        $filePath = $fileDeleteMessage->getFilePath();
        if (null !== $filePath && file_exists($filePath)) {
            @unlink($filePath);
        }

        $this->fileDeleteService->processPending();
    }
}
