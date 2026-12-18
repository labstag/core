<?php

declare(strict_types=1);

namespace Labstag\Tests\Unit\Service;

use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Labstag\Data\DataInterface;
use Labstag\Repository\PageRepository;
use Labstag\Service\CacheService;
use Labstag\Service\SlugService;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\HttpFoundation\RequestStack;

final class SlugServiceTest extends TestCase
{

    private CacheService $cacheService;

    private EntityManagerInterface $entityManager;

    private RequestStack $requestStack;

    private SlugService $slugService;

    #[Test]
    #[Group('unit')]
    public function forEntityThrowsOnUnsupported(): void
    {
        $entity = new stdClass();
        $this->expectException(InvalidArgumentException::class);
        $this->slugService->forEntity($entity);
    }

    #[Test]
    #[Group('unit')]
    public function forEntityUsesMatchingData(): void
    {
        $data = $this->createStub(DataInterface::class);
        $data->method('supportsData')->willReturn(true);
        $data->method('generateSlug')->willReturn(
            ['slug' => 'foo']
        );
        $service = new SlugService([$data], $this->createStub(PageRepository::class), $this->requestStack, $this->cacheService, $this->entityManager);
        $this->assertSame(
            ['slug' => 'foo'],
            $service->forEntity(new stdClass())
        );
    }

    #[Test]
    #[Group('unit')]
    public function getEntityBySlugNoMatch(): void
    {
        $this->assertNull($this->slugService->getEntityBySlug('nope'));
    }

    #[Test]
    #[Group('unit')]
    public function getEntityBySlugNullWhenNoMatch(): void
    {
        $this->assertNull($this->slugService->getEntityBySlug(null));
    }

    protected function setUp(): void
    {
        $this->requestStack  = new RequestStack();
        $this->cacheService  = $this->createStub(CacheService::class);
        $this->cacheService->method('get')->willReturnCallback(static fn (string $key, callable $callback, int $ttl = 60): mixed => $callback());
        $this->entityManager = $this->createStub(EntityManagerInterface::class);
        $this->slugService   = new SlugService([], $this->createStub(PageRepository::class), $this->requestStack, $this->cacheService, $this->entityManager);
    }
}
