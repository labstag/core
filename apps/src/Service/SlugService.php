<?php

namespace Labstag\Service;

use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Labstag\Entity\Page;
use Labstag\Enum\PageEnum;
use Labstag\Repository\PageRepository;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\RequestStack;

class SlugService
{

    /**
     * @var array<string, mixed>
     */
    private array $resolved = [];

    /**
     * @var array<string, mixed>
     */
    private array $types = [];

    public function __construct(
        #[AutowireIterator('labstag.datas')]
        private readonly iterable $datas,
        private PageRepository $pageRepository,
        private RequestStack $requestStack,
        private CacheService $cacheService,
        private EntityManagerInterface $entityManager,
    )
    {
    }

    public function forEntity(object $entity): array
    {
        foreach ($this->datas as $data) {
            if ($data->supportsData($entity)) {
                return $data->generateSlug($entity);
            }
        }

        throw new InvalidArgumentException(sprintf('Unsupported entity type: %s', get_debug_type($entity)));
    }

    public function getEntity(): ?object
    {
        $request = $this->requestStack->getCurrentRequest();
        $slug    = $request->attributes->get('slug');

        return $this->getEntityBySlug($slug);
    }

    public function getEntityBySlug(?string $slug): ?object
    {
        $key = (string) $slug;
        if (array_key_exists($key, $this->resolved)) {
            return $this->resolved[$key];
        }

        $cacheKey = 'front.slug.' . hash('sha256', $key);
        $cached   = $this->cacheService->get(
            $cacheKey,
            function () use ($key): array {
                foreach ($this->datas as $data) {
                    $classe = new ReflectionClass($data);
                    if (!$classe->hasMethod('getEntity') || !$data->match($key)) {
                        continue;
                    }

                    $entity = $data->getEntity($key);
                    if (is_object($entity) && method_exists($entity, 'getId') && null !== $entity->getId()) {
                        return [
                            'entity' => $entity::class,
                            'id'     => (string) $entity->getId(),
                        ];
                    }

                    return ['none' => true];
                }

                return ['none' => true];
            },
            300
        );

        if (!is_array($cached) || !isset($cached['entity'], $cached['id'])) {
            return $this->resolved[$key] = null;
        }

        $entity = $this->entityManager->getRepository($cached['entity'])->find($cached['id']);

        return $this->resolved[$key] = $entity;
    }

    public function getPageByType(string $type): ?Page
    {
        $types = $this->getPageByTypes();

        return $types[$type] ?? null;
    }

    /**
     * @return mixed[]
     */
    private function getPageByTypes(): array
    {
        if ([] !== $this->types) {
            return $this->types;
        }

        $types = [];
        $data  = PageEnum::cases();
        foreach ($data as $row) {
            if ($row->value == PageEnum::PAGE->value) {
                continue;
            }

            $types[$row->value] = $this->pageRepository->getOneByType($row->value);
        }

        $this->types = $types;

        return $types;
    }
}
