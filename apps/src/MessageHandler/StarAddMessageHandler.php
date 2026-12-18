<?php

namespace Labstag\MessageHandler;

use Labstag\Message\StarAddMessage;
use Labstag\Message\StarMessage;
use Labstag\Service\FileService;
use Labstag\Service\MessageDispatcherService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class StarAddMessageHandler
{
    public function __construct(
        protected FileService $fileService,
        private MessageDispatcherService $messageDispatcherService
    )
    {
    }

    public function __invoke(StarAddMessage $starAddMessage): void
    {
        unset($starAddMessage);
        $filename     = 'stars.json';
        $file         = $this->fileService->getFileInAdapter('private', $filename);
        if (!is_file($file)) {
            return;
        }

        $json = file_get_contents($file);
        $data = json_decode($json, true);
        if (JSON_ERROR_NONE !== json_last_error()) {
            return;
        }

        $dataJson = [];
        foreach ($data as $page) {
            $dataJson = array_merge($dataJson, $page);
        }

        foreach ($dataJson as $data) {
            if (true == $data['private']) {
                continue;
            }

            $this->messageDispatcherService->dispatch(new StarMessage($data));
        }
    }
}
