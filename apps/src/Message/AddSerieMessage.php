<?php

namespace Labstag\Message;

use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage('async')]
final class AddSerieMessage
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        private array $data,
    )
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }
}
