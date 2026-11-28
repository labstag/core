<?php

declare(strict_types=1);

namespace Labstag\Service;

use Throwable;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Labstag\Message\FileDeleteMessage;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;

class FileDeleteService
{
    private string $listFile;

    public function __construct(
        private MessageBusInterface $messageBus,
        private EntityManagerInterface $entityManager,
        private ParameterBagInterface $parameterBag,
    ) {
        $this->listFile = $this->parameterBag->get('kernel.project_dir') . '/apps/private/file_delete_list.txt';
    }

    public function add(string $filePath, int $delayMs = 120000): void
    {
        $directory = dirname($this->listFile);
        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $existing = [];
        if (file_exists($this->listFile)) {
            $existing = file($this->listFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        }

        if (!in_array($filePath, $existing, true)) {
            file_put_contents($this->listFile, $filePath . "\n", FILE_APPEND | LOCK_EX);
        }

        $this->reschedule($delayMs);
    }

    public function processPending(): void
    {
        if (!file_exists($this->listFile)) {
            return;
        }

        $paths = file($this->listFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($paths as $path) {
            if (is_string($path) && '' !== $path && file_exists($path)) {
                @unlink($path);
            }
        }

        @unlink($this->listFile);
    }

    private function reschedule(int $delayMs): void
    {
        $connection = $this->entityManager->getConnection();

        try {
            $ids = $connection->fetchFirstColumn(
                "SELECT id FROM messenger_messages WHERE body LIKE '%FileDeleteMessage%'"
            );
        } catch (Throwable) {
            $ids = [];
        }

        if ($ids !== []) {
            try {
                $availableAt = new DateTimeImmutable()
                    ->modify('+' . intdiv($delayMs, 1000) . ' seconds')
                    ->format('Y-m-d H:i:s');
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $connection->executeStatement(
                    "UPDATE messenger_messages SET available_at = ? WHERE id IN (" . $placeholders . ")",
                    array_merge([$availableAt], $ids)
                );

                return;
            } catch (Throwable) {
                unset($availableAt);
                // Fall through to dispatch.
            }
        }

        $this->messageBus->dispatch(new FileDeleteMessage(), [new DelayStamp($delayMs)]);
    }
}
