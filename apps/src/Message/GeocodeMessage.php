<?php

namespace Labstag\Message;

use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage('async')]
final class GeocodeMessage
{
    /**
     * @param list<string> $data
     */
    public function __construct(
        private array $data,
    )
    {
    }

    /**
     * @return list<string>
     */
    public function getData(): array
    {
        return $this->data;
    }
}
