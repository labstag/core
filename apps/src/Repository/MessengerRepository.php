<?php

namespace Labstag\Repository;

use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Labstag\Entity\Messenger;

class MessengerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Messenger::class);
    }

    public function cleanupExpired(int $batch = 500): int
    {
        $total = 0;
        do {
            $ids = $this->createQueryBuilder('m')->select('m.id')->where('m.status = :s')->andWhere('m.expiresAt IS NOT NULL')->andWhere('m.expiresAt < :now')->setParameter('s', Messenger::STATUS_SUCCESS)->setParameter('now', new DateTimeImmutable())->setMaxResults($batch)->getQuery()->getSingleColumnResult();

            if ([] === $ids) {
                break;
            }

            $affected = $this->createQueryBuilder('m')->delete()->where('m.id IN (:ids)')->setParameter('ids', $ids)->getQuery()->execute();

            $total += $affected;
            $count = count($ids);
        } while ($count >= $batch);

        return $total;
    }

    public function countByMessageClass(): array
    {
        $rows = $this->createQueryBuilder('m')->select('m.messageClass AS class, COUNT(m.id) AS c')->groupBy('m.messageClass')->getQuery()->getArrayResult();

        $out = [];
        foreach ($rows as $row) {
            if (is_string($row['class']) && '' !== $row['class']) {
                $out[$row['class']] = (int) $row['c'];
            }
        }

        return $out;
    }

    public function countByStatus(): array
    {
        $rows = $this->createQueryBuilder('m')->select('m.status AS status, COUNT(m.id) AS c')->groupBy('m.status')->getQuery()->getArrayResult();
        $out  = [];
        foreach ($rows as $row) {
            $out[$row['status']] = (int) $row['c'];
        }

        return $out;
    }

    public function countExpired(): int
    {
        return (int) $this->createQueryBuilder('m')->select('COUNT(m.id)')->where('m.status = :s')->andWhere('m.expiresAt IS NOT NULL')->andWhere('m.expiresAt < :now')->setParameter('s', Messenger::STATUS_SUCCESS)->setParameter('now', new DateTimeImmutable())->getQuery()->getSingleScalarResult();
    }

    public function findByCorrelationId(string $correlationId): ?Messenger
    {
        return $this->findOneBy(
            ['correlationId' => $correlationId]
        );
    }

    public function findByStatus(string $status): array
    {
        return $this->findBy(
            ['status' => $status]
        );
    }

    public function findDistinctMessageClasses(): array
    {
        $rows = $this->createQueryBuilder('m')->select('DISTINCT m.messageClass AS c')->getQuery()->getSingleColumnResult();

        $choices = [];
        foreach ($rows as $class) {
            if (is_string($class) && '' !== $class) {
                $choices[$class] = $class;
            }
        }

        return $choices;
    }
}
