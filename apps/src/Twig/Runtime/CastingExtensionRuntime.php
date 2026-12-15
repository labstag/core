<?php

namespace Labstag\Twig\Runtime;

use Doctrine\ORM\EntityManagerInterface;
use Labstag\Entity\Episode;
use Labstag\Entity\Movie;
use Labstag\Entity\Person;
use Labstag\Entity\Serie;
use Twig\Extension\RuntimeExtensionInterface;

class CastingExtensionRuntime implements RuntimeExtensionInterface
{

    /**
     * @var array<mixed>
     */
    protected array $persons = [];

    public function __construct(
        protected EntityManagerInterface $entityManager,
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
        $repository = $this->entityManager->getRepository(Episode::class);
        $episodes   = $repository->getByCasting($data->getId());
        $tab['cast'] = $this->getPersonByEntity($episodes, 'cast', $data->getId());
        $tab['crew'] = $this->filterSeen($this->getPersonByEntity($episodes, 'crew', $data->getId()), $tab['cast']);

        return $tab;
    }

    /** @param mixed $data */
    /**
     * @return array<mixed>
     */
    public function movies($data): array
    {
        $repository = $this->entityManager->getRepository(Movie::class);
        $movies     = $repository->getByCasting($data->getId());
        $tab['cast'] = $this->getPersonByEntity($movies, 'cast', $data->getId());
        $tab['crew'] = $this->filterSeen($this->getPersonByEntity($movies, 'crew', $data->getId()), $tab['cast']);

        return $tab;
    }

    /** @param mixed $data */
    /**
     * @return array<mixed>
     */
    public function series($data): array
    {
        $repository = $this->entityManager->getRepository(Serie::class);
        $series     = $repository->getByCasting($data->getId());
        $tab['cast'] = $this->getPersonByEntity($series, 'cast', $data->getId());
        $tab['crew'] = $this->filterSeen($this->getPersonByEntity($series, 'crew', $data->getId()), $tab['cast']);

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
