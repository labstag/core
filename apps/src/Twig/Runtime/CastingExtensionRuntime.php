<?php

namespace Labstag\Twig\Runtime;

use Doctrine\ORM\EntityManagerInterface;
use Labstag\Entity\Episode;
use Labstag\Entity\Movie;
use Labstag\Entity\Person;
use Labstag\Entity\Serie;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Twig\Extension\RuntimeExtensionInterface;

class CastingExtensionRuntime implements RuntimeExtensionInterface
{

    /**
     * @var array<mixed>
     */
    protected array $persons = [];

    public function __construct(
        protected EntityManagerInterface $entityManager,
        protected CacheInterface $cache,
    )
    {
        // Inject dependencies if needed
    }

    /** @param mixed $data */
    /**
     * @return array<mixed>
     */
    public function acting($data): array
    {
        return $this->getByType('Acting', $data);
    }

    /**
     * @param mixed $data
     */
    public function cast($data): mixed
    {
        if (method_exists($data, 'getCasting')) {
            $tab = $data->getCasting();
            $tab = (is_array($tab) && isset($tab['cast'])) ? $tab['cast'] : [];

            return $this->getPersons($tab);
        }

        return [];
    }

    /**
     * @param mixed $data
     */
    public function crew($data): mixed
    {
        if (method_exists($data, 'getCasting')) {
            $tab = $data->getCasting();
            $tab = (is_array($tab) && isset($tab['crew'])) ? $tab['crew'] : [];

            return $this->getPersons($tab);
        }

        return [];
    }

    /** @param mixed $data */
    /**
     * @return array<mixed>
     */
    public function episodes($data): array
    {
        return $this->buildCastingTab(Episode::class, 'episode', $data->getId());
    }

    /** @param mixed $data */
    /**
     * @return array<mixed>
     */
    public function movies($data): array
    {
        return $this->buildCastingTab(Movie::class, 'movie', $data->getId());
    }

    /** @param mixed $data */
    /**
     * @return array<mixed>
     */
    public function series($data): array
    {
        return $this->buildCastingTab(Serie::class, 'serie', $data->getId());
    }

    /**
     * @return array<mixed>
     */
    private function buildCastingTab(string $class, string $table, string $personId): array
    {
        $ids = $this->cache->get(
            'casting.' . $table . '.' . $personId,
            function (ItemInterface $item) use ($table, $personId): array {
                $item->expiresAfter(3600);
                $conn = $this->entityManager->getConnection();

                try {
                    $conn->executeStatement('SET SESSION max_statement_time=5');

                    return $conn->fetchFirstColumn(
                        'SELECT id FROM ' . $table . ' WHERE casting LIKE ? AND deleted_at IS NULL',
                        ['%' . $personId . '%']
                    );
                } catch (\Throwable) {
                    $item->expiresAfter(30);

                    return [];
                } finally {
                    try {
                        $conn->executeStatement('SET SESSION max_statement_time=0');
                    } catch (\Throwable) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
                    }
                }
            }
        );

        $entities    = [] !== $ids ? $this->entityManager->getRepository($class)->findBy(['id' => $ids]) : [];
        $tab['cast'] = $this->getPersonByEntity($entities, 'cast', $personId);
        $tab['crew'] = $this->filterSeen($this->getPersonByEntity($entities, 'crew', $personId), $tab['cast']);

        return $tab;
    }

    /** @param mixed $data */
    /**
     * @return array<mixed>
     */
    private function getByType(string $type, $data): array
    {
        $casting = [];
        foreach ($data as $row) {
            if ($row->getKnownForDepartment() != $type) {
                continue;
            }

            $casting[] = $row;
        }

        return $casting;
    }

    private function getPerson(string $personId): ?Person
    {
        if (isset($this->persons[$personId])) {
            return $this->persons[$personId];
        }

        $repository               = $this->entityManager->getRepository(Person::class);
        $person                   = $repository->find($personId);
        $this->persons[$personId] = $person;

        return $person;
    }

    /** @param array<mixed> $entities */
    /**
     * @return array<mixed>
     */
    private function getPersonByEntity(array $entities, string $type, string $personId): array
    {
        $tab = [];
        $seen = [];
        foreach ($entities as $entity) {
            $casting = $entity->getCasting();
            if (!isset($casting[$type])) {
                continue;
            }

            foreach ($casting[$type] as $row) {
                if ($row['personId'] != $personId) {
                    continue;
                }

                $id = $entity->getId();
                if (isset($seen[$id])) {
                    continue;
                }

                $seen[$id] = true;
                $row['entity'] = $entity;

                $tab[] = $row;
            }
        }

        return $tab;
    }

    /**
     * @param array<mixed> $rows
     * @param array<mixed> $existing
     *
     * @return array<mixed>
     */
    private function filterSeen(array $rows, array $existing): array
    {
        $seen = [];
        foreach ($existing as $row) {
            $seen[$row['entity']->getId()] = true;
        }

        $filtered = [];
        foreach ($rows as $row) {
            $id = $row['entity']->getId();
            if (isset($seen[$id])) {
                continue;
            }

            $seen[$id] = true;
            $filtered[] = $row;
        }

        return $filtered;
    }

    /** @param array<mixed> $tab */
    /**
     * @return array<mixed>
     */
    private function getPersons(array $tab): array
    {
        $persons = [];
        foreach ($tab as $row) {
            $row['person'] = $this->getPerson($row['personId'] ?? '');
            $persons[]     = $row;
        }

        return $persons;
    }
}
