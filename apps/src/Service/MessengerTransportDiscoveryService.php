<?php

namespace Labstag\Service;

use Labstag\MessengerInspector\Transport\GenericTransportAdapter;
use Labstag\MessengerInspector\Transport\TransportRegistry;

class MessengerTransportDiscoveryService
{
    public function __construct(
        private TransportRegistry $registry
    )
    {
    }

    public function discover(array $transportConfig): void
    {
        foreach ($transportConfig as $name => $dsn) {
            $type = $this->detectType((string) $dsn);
            $this->registry->register(new GenericTransportAdapter($name, $type));
        }
    }


    private function detectType(string $dsn): string
    {
        if (str_starts_with($dsn, 'doctrine://')) {
            return 'doctrine';
        }

        if (str_starts_with($dsn, 'redis://')) {
            return 'redis';
        }

        if (str_starts_with($dsn, 'amqp://') || str_starts_with($dsn, 'amqps://')) {
            return 'amqp';
        }

        if (str_starts_with($dsn, 'sqs://')) {
            return 'sqs';
        }

        if ('sync://' === $dsn || str_starts_with($dsn, 'sync://')) {
            return 'sync';
        }

        if (str_starts_with($dsn, 'in-memory://')) {
            return 'in-memory';
        }

        return 'unknown';
    }
}
