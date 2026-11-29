<?php

declare(strict_types=1);

namespace Labstag\Message;

use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage('async')]
final class FileDeleteMessage
{
    public function __construct(
        private ?string $filePath = null,
    )
    {
    }

    public function getFilePath(): ?string
    {
        return $this->filePath;
    }
}
