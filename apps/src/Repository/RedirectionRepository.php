<?php

namespace Labstag\Repository;

use Doctrine\Persistence\ManagerRegistry;
use Labstag\Entity\Redirection;

/**
 * @extends RepositoryAbstract<Redirection>
 */
class RedirectionRepository extends RepositoryAbstract
{
    public function __construct(ManagerRegistry $managerRegistry)
    {
        parent::__construct($managerRegistry, Redirection::class);
    }

    /**
     * @return Redirection[]
     */
    public function findEnabled(bool $regex): array
    {
        $query = $this->createQueryBuilder('r')->andWhere('r.enable = true')->andWhere('r.regex = :regex')->setParameter(
            'regex',
            $regex
        )->orderBy('r.position', 'ASC')->getQuery();
        $query->enableResultCache(3600, 'redirection-enabled-' . ($regex ? '1' : '0'));

        return $query->getResult();
    }
}
