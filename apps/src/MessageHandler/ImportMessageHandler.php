<?php

namespace Labstag\MessageHandler;

use Labstag\Message\AddMovieMessage;
use Labstag\Message\AddSerieMessage;
use Labstag\Message\ImportMessage;
use Labstag\Message\SearchGameMessage;
use Labstag\Service\FileService;
use Labstag\Service\MessageDispatcherService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class ImportMessageHandler
{
    public function __construct(
        private FileService $fileService,
        private MessageDispatcherService $messageDispatcherService,
    )
    {
    }

    public function __invoke(ImportMessage $importMessage): void
    {
        $fileName   = $importMessage->getFile();
        $type       = $importMessage->getType();
        $data       = $importMessage->getData();
        $file       = $this->fileService->getFileInAdapter('private', $fileName);
        $fileFormat = $this->detectFileFormat($file);

        match ($fileFormat) {
            'csv'   => $this->importCsvFile($file, $data, $type),
            'xml'   => $this->importXmlFile($file, $data, $type),
            default => null,
        };
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $data
     */
    private function createMessage(string $type, array $row, array $data): ?object
    {
        return match ($type) {
            'game'  => new SearchGameMessage($row, $data['platform'] ?? ''),
            'serie' => new AddSerieMessage($row),
            'movie' => new AddMovieMessage($row),
            default => null,
        };
    }

    private function detectFileFormat(string $file): string
    {
        $mimeType  = mime_content_type($file);
        $extension = pathinfo($file, PATHINFO_EXTENSION);

        return match ($mimeType) {
            'text/csv' => 'csv',
            'text/xml' => 'xml',
            default    => match ($extension) {
                'csv'   => 'csv',
                'xml'   => 'xml',
                default => 'unknown',
            },
        };
    }

    /**
     * @param array<string, mixed> $data
     */
    private function importCsvFile(string $path, array $data, string $type): void
    {
        $delimiter = match ($type) {
            'game'  => ',',
            'serie' => ';',
            'movie' => ';',
            default => ',',
        };

        $rows   = $this->fileService->getimportCsvFile($path, $delimiter);
        $newrow = $rows;
        if (isset($rows[0]['Nom'])) {
            $newrow = [];
            foreach ($rows as $row) {
                $newrow[$row['Nom']] = $row;
            }
        }

        foreach ($rows as $row) {
            $message = $this->createMessage($type, $row, $data);

            if (!is_null($message)) {
                $this->messageDispatcherService->dispatch($message);
            }
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function importXmlFile(string $path, array $data, string $type): void
    {
        $rows   = $this->fileService->getimportXmlFile($path);
        $newrow = [];
        foreach ($rows as $row) {
            $newrow[$row['name']] = $row;
        }

        foreach ($newrow as $row) {
            $message = $this->createMessage($type, $row, $data);

            if (!is_null($message)) {
                $this->messageDispatcherService->dispatch($message);
            }
        }
    }
}
