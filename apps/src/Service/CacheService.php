<?php

namespace Labstag\Service;

use Exception;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class CacheService
{
    public function __construct(
        private CacheInterface $cache,
        private LoggerInterface $logger,
    )
    {
    }

    public function get(string $key, callable $callback, int $ttl = 60): mixed
    {
        try {
            return $this->cache->get(
                $key,
                function (ItemInterface $item) use ($callback, $ttl): mixed {
                    $item->expiresAfter($ttl);

                    return $callback($item);
                }
            );
        } catch (Exception $exception) {
            $this->logger->error(
                'Cache error',
                [
                    'key'   => $key,
                    'error' => $exception->getMessage(),
                ]
            );

            return $callback();
        }
    }
}
