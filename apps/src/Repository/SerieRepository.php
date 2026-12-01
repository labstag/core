<?php

namespace Labstag\Repository;

use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Labstag\Entity\Season;
use Labstag\Entity\Serie;
use SortDirection;
use Symfony\Component\Intl\Countries;

/**
 * @extends RepositoryAbstract<Serie>
 */
class SerieRepository extends RepositoryAbstract
{
    public function __construct(ManagerRegistry $managerRegistry)
    {
        parent::__construct($managerRegistry, Serie::class);
    }

    public function delete(object $entity): void
    {
        if ($entity instanceof Serie) {
            $filters    = $this->getEntityManager()->getFilters();
            $wasEnabled = $filters->has('softdeleteable') && $filters->isEnabled('softdeleteable');
            if ($wasEnabled) {
                $filters->disable('softdeleteable');
            }

            $seasons = $this->getEntityManager()->getRepository(Season::class)->findBy(
                ['refserie' => $entity]
            );
            foreach ($seasons as $season) {
                $this->getEntityManager()->getRepository(Season::class)->delete($season);
            }

            $castings = $this->getEntityManager()->getRepository(Casting::class)->findBy(
                ['refSerie' => $entity]
            );
            foreach ($castings as $casting) {
                $this->getEntityManager()->remove($casting);
            }

            if ($wasEnabled && $filters->has('softdeleteable') && !$filters->isEnabled('softdeleteable')) {
                $filters->enable('softdeleteable');
            }
        }

        parent::delete($entity);
    }

    /**
     * @return array<string, mixed>
     */
    public function findAllUniqueCountries(): array
    {
        $queryBuilder = $this->createQueryBuilder('s');
        $queryBuilder->select('DISTINCT s.countries');
        $queryBuilder->where('s.enable = :enable');
        $queryBuilder->setParameter('enable', true);
        $queryBuilder->orderBy('s.countries', SortDirection::Ascending);

        $query = $queryBuilder->getQuery();
        $query->enableResultCache(3600, 'series-unique-countries');

        $data    = $query->getSingleColumnResult();
        $country = [];
        foreach ($data as $value) {
            if (!is_null($value)) {
                $country = array_merge($country, json_decode((string) $value));
            }
        }

        $country = array_unique($country);
        sort($country, SORT_STRING);
        $data    = $country;
        $country = [];
        foreach ($data as $value) {
            $country[Countries::getName($value)] = $value;
        }

        return $country;
    }

    /**
     * @return array<string, mixed>
     */
    public function findAllUniqueYear(): array
    {
        $queryBuilder = $this->createQueryBuilder('s');
        $queryBuilder->select('DISTINCT YEAR(s.releaseDate)');
        $queryBuilder->where('s.enable = :enable');
        $queryBuilder->setParameter('enable', true);
        $queryBuilder->orderBy('s.releaseDate', SortDirection::Ascending);

        $query = $queryBuilder->getQuery();
        $query->enableResultCache(3600, 'series-unique-releaseDate');

        return $query->getSingleColumnResult();
    }

    public function findAllUpdate(): mixed
    {
        $queryBuilder = $this->createQueryBuilder('s');
        $queryBuilder->where('s.inProduction != 0 OR s.inProduction IS NULL');
        $queryBuilder->orderBy('s.title', SortDirection::Ascending);

        $query        = $queryBuilder->getQuery();

        return $query->getResult();
    }

    /**
     * @param array<string> $excludedImdbIds
     * @return list<Serie>
     */
    public function findSeriesNotInImdbList(array $excludedImdbIds = []): array
    {
        $queryBuilder = $this->createQueryBuilder('s');
        $queryBuilder->where('s.imdb NOT IN (:imdbIds)');
        $queryBuilder->setParameter('imdbIds', $excludedImdbIds);

        $query = $queryBuilder->getQuery();
        $query->enableResultCache(3600, 'series-not-in-imdb-list');

        return $query->getResult();
    }

    public function getAllActivate(): mixed
    {
        $queryBuilder = $this->getQueryBuilder();
        $query        = $queryBuilder->getQuery();
        $query->enableResultCache(600, 'serie_activate');

        return $query->getResult();
    }

    /**
     * @return list<string>
     */
    public function getAllIds(): array
    {
        $queryBuilder = $this->createQueryBuilder('s');
        $queryBuilder->select('s.id');

        return $queryBuilder->getQuery()->getSingleColumnResult();
    }

    /**
     * @return array<int, mixed>
     */
    public function getAllJsonFields(): array
    {
        $queryBuilder = $this->createQueryBuilder('m');
        $queryBuilder->select('m.json');

        $rows = $queryBuilder->getQuery()->getScalarResult();

        return array_column($rows, 'json');
    }

    /**
     * @return array<int, mixed>
     */
    public function getAllJsonTmdb(): array
    {
        $queryBuilder = $this->createQueryBuilder('s');
        $queryBuilder->select('s.tmdb');

        $rows = $queryBuilder->getQuery()->getScalarResult();

        return array_column($rows, 'tmdb');
    }

    /**
     * @return array<int, mixed>
     */
    public function getAllTmdb(): array
    {
        $queryBuilder = $this->createQueryBuilder('s');
        $queryBuilder->select('s.tmdb');

        $result = $queryBuilder->getQuery()->getArrayResult();

        return array_column($result, 'tmdb');
    }

    /**
     * @return list<Serie>
     */
    public function getByCasting(string $personId): array
    {
        $queryBuilder = $this->createQueryBuilder('s');
        $queryBuilder->where('s.casting LIKE :needle');
        $queryBuilder->setParameter('needle', '%' . $personId . '%');

        $query = $queryBuilder->getQuery();
        $query->enableResultCache(3600, 'series-by-casting-' . $personId);

        return $query->getResult();
    }

    /**
     * @return array<string, mixed>
     */
    public function getCountries(): array
    {
        $queryBuilder = $this->createQueryBuilder('s');
        $queryBuilder->select('DISTINCT s.countries');
        $queryBuilder->orderBy('s.countries', SortDirection::Ascending);

        $query = $queryBuilder->getQuery();
        $query->enableResultCache(3600, 'series-unique-countries');

        $data           = $query->getSingleColumnResult();
        $countries      = [];
        foreach ($data as $value) {
            if (!is_null($value) && '' !== $value) {
                $decoded = json_decode((string) $value);
                foreach ($decoded as $country) {
                    $name             = Countries::getName($country);
                    $countries[$name] = $country;
                }
            }
        }

        ksort($countries);

        return $countries;
    }

    /**
     * @return list<string>
     */
    public function getIdsInProduction(): array
    {
        $queryBuilder = $this->createQueryBuilder('s');
        $queryBuilder->select('s.id');
        $queryBuilder->where('s.inProduction = :inProduction');
        $queryBuilder->setParameter('inProduction', true);

        return $queryBuilder->getQuery()->getSingleColumnResult();
    }

    public function getQueryBuilder(): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('s');
        $queryBuilder->where('s.enable = :enable');
        $queryBuilder->setParameter('enable', true);
        $queryBuilder->leftJoin('s.categories', 'c')->addSelect('c');

        return $queryBuilder->orderBy('s.title', SortDirection::Ascending);
    }

    /**
     * @return Query<mixed, mixed>
     */
    public function getQueryPaginator(?string $categorySlug): Query
    {
        $queryBuilder = $this->getQueryBuilder();
        if (!is_null($categorySlug)) {
            $queryBuilder->andWhere('c.slug = :categorySlug');
            $queryBuilder->setParameter('categorySlug', $categorySlug);
        }

        $query        = $queryBuilder->getQuery();
        $dql          = $query->getDQL();
        $query->enableResultCache(3600, 'series-query-paginator-' . md5((string) $dql));

        return $query;
    }

    public function remove(object $entity): void
    {
        if ($entity instanceof Serie) {
            $seasons = $this->getEntityManager()->getRepository(Season::class)->findBy(
                ['refserie' => $entity]
            );
            foreach ($seasons as $season) {
                $this->getEntityManager()->getRepository(Season::class)->remove($season);
            }

            $this->getEntityManager()->flush();
        }

        parent::remove($entity);
    }
}
