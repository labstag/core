<?php

namespace Labstag\Repository;

use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\Parameter;
use Doctrine\Persistence\ManagerRegistry;
use Labstag\Entity\Episode;
use Labstag\Entity\Season;
use SortDirection;

/**
 * @extends RepositoryAbstract<Episode>
 */
class EpisodeRepository extends RepositoryAbstract
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Episode::class);
    }

    public function delete(object $entity): void
    {
        if ($entity instanceof Episode) {
            $filters    = $this->getEntityManager()->getFilters();
            $wasEnabled = $filters->has('softdeleteable') && $filters->isEnabled('softdeleteable');
            if ($wasEnabled) {
                $filters->disable('softdeleteable');
            }

            $this->getEntityManager()->flush();

            if ($wasEnabled && $filters->has('softdeleteable') && !$filters->isEnabled('softdeleteable')) {
                $filters->enable('softdeleteable');
            }
        }

        parent::delete($entity);
    }

    /**
     * @return list<string>
     */
    public function findIncomplete(int $limit = 100, int $days = 7): array
    {
        $threshold = new DateTimeImmutable('-' . $days . ' days');

        $queryBuilder = $this->createQueryBuilder('e');
        $queryBuilder->select('e.id');
        $queryBuilder->andWhere('e.tmdb IS NOT NULL');
        $queryBuilder->andWhere("e.airDate IS NULL OR e.img IS NULL OR e.img = ''");
        $queryBuilder->andWhere('e.updatedAt IS NULL OR e.updatedAt < :threshold');
        $queryBuilder->setParameter('threshold', $threshold);
        $queryBuilder->setMaxResults($limit);

        return $queryBuilder->getQuery()->getSingleColumnResult();
    }

    /**
     * @return Episode[]
     */
    public function getByCasting(string $personId): array
    {
        $queryBuilder = $this->createQueryBuilder('e');
        $queryBuilder->where('e.casting LIKE :needle');
        $queryBuilder->setParameter('needle', '%' . $personId . '%');

        $query = $queryBuilder->getQuery();
        $query->enableResultCache(3600, 'episodes-by-casting-' . $personId);

        return $query->getResult();
    }

    /**
     * @return Episode[]
     */
    public function getdeleteTrashBySeason(Season $season): array
    {
        $queryBuilder = $this->createQueryBuilder('e');
        $queryBuilder->where('e.refseason = :refseason');
        $queryBuilder->andWhere('e.deletedAt IS NOT NULL');
        $queryBuilder->setParameter('refseason', $season);
        return $queryBuilder->getQuery()->getResult();
    }

    /**
     * @return Query<mixed, mixed>
     */
    public function getQueryPaginator(Season $season): Query
    {
        $data = new ArrayCollection();
        $data->add(new Parameter('enable', true));
        $data->add(new Parameter('refseason', $season));
        $data->add(new Parameter('now', new DateTimeImmutable()));

        $queryBuilder = $this->createQueryBuilder('e');
        $queryBuilder->where('e.enable = :enable');
        $queryBuilder->andWhere('e.refseason = :refseason');
        $queryBuilder->andWhere('(e.airDate <= :now OR e.airDate IS NULL)');
        $queryBuilder->setParameters($data);
        $queryBuilder->orderBy('e.number', SortDirection::Ascending);

        return $queryBuilder->getQuery();
    }

    public function remove(object $entity): void
    {
        if ($entity instanceof Episode) {
            $this->getEntityManager()->flush();
        }

        parent::remove($entity);
    }
}
