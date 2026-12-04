<?php

namespace Labstag\Repository;

use DateTime;
use Doctrine\Persistence\ManagerRegistry;
use Labstag\Entity\BanIp;

/**
 * @extends RepositoryAbstract<BanIp>
 */
class BanIpRepository extends RepositoryAbstract
{
    public function __construct(ManagerRegistry $managerRegistry)
    {
        parent::__construct($managerRegistry, BanIp::class);
    }

    /**
     * @return BanIp[]
     */
    public function findOlderThanOneDay(): array
    {
        return $this->findOlderThanOneDayAutomatic();
    }

    /**
     * @return BanIp[]
     */
    public function findOlderThanOneDayAutomatic(): array
    {
        $oneDayAgo = new DateTime('-1 day');

        $queryBuilder = $this->createQueryBuilder('b');
        $queryBuilder->where('b.createdAt <= :oneDayAgo');
        $queryBuilder->andWhere('b.automatic = :automatic');
        $queryBuilder->setParameter('oneDayAgo', $oneDayAgo);
        $queryBuilder->setParameter('automatic', true);

        return $queryBuilder->getQuery()->getResult();
    }
}
