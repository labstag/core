<?php

namespace Labstag\Repository;

use DateTime;
use Doctrine\Persistence\ManagerRegistry;
use Labstag\Entity\HttpErrorLogs;
use SortDirection;

/**
 * @extends RepositoryAbstract<HttpErrorLogs>
 */
class HttpErrorLogsRepository extends RepositoryAbstract
{
    public function __construct(ManagerRegistry $managerRegistry)
    {
        parent::__construct($managerRegistry, HttpErrorLogs::class);
    }

    public function countRecentByInternetProtocol(string $internetProtocol, DateTime $since): int
    {
        $queryBuilder = $this->createQueryBuilder('hel');
        $queryBuilder->select('COUNT(hel.id)');
        $queryBuilder->where('hel.internetProtocol = :internetProtocol');
        $queryBuilder->andWhere('hel.refuser IS NULL');
        $queryBuilder->andWhere('hel.lastSeenAt >= :since');
        $queryBuilder->setParameter('internetProtocol', $internetProtocol);
        $queryBuilder->setParameter('since', $since);

        return (int) $queryBuilder->getQuery()->getSingleScalarResult();
    }

    public function deleteOlderThan(DateTime $before): int
    {
        $query = $this->getEntityManager()->createQuery(
            'DELETE FROM ' . HttpErrorLogs::class . ' hel WHERE (hel.lastSeenAt IS NOT NULL AND hel.lastSeenAt <= :before) OR (hel.lastSeenAt IS NULL AND hel.createdAt <= :before)'
        );
        $query->setParameter('before', $before);

        return (int) $query->execute();
    }

    /**
     * @return list<array<string, int<0, max>|string>>
     */
    public function getAllinternetProtocolWithNbr(int $nbr, DateTime $since): array
    {
        $queryBuilder = $this->createQueryBuilder('hel');
        $queryBuilder->select('hel.internetProtocol, COUNT(hel.internetProtocol) AS nbr');
        $queryBuilder->groupBy('hel.internetProtocol');
        $queryBuilder->having('nbr >= :nbr');
        $queryBuilder->andWhere('hel.refuser IS NULL');
        $queryBuilder->andWhere('hel.lastSeenAt >= :since');
        $queryBuilder->setParameter('nbr', $nbr);
        $queryBuilder->setParameter('since', $since);
        $queryBuilder->orderBy('nbr', SortDirection::Descending);

        $query  = $queryBuilder->getQuery();
        $bucket = (string) (int) floor($since->getTimestamp() / 3600);
        $query->enableResultCache(3600, 'http-error-logs-ip-nbr-' . $nbr . '-' . $bucket);

        return $query->getResult();
    }
}
