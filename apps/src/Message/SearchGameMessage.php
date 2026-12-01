<?php

namespace Labstag\Message;

use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage('async')]
final class SearchGameMessage
{
    public function __construct(
        /**
         * @var array<string, mixed>
         */
        private array $data,
        private string $platform = '',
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

    public function getPlatform(): string
    {
        return $this->platform;
    }
}
