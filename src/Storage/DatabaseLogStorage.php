<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Storage;

use Doctrine\ORM\EntityManagerInterface;
use SymfonyOpenSystemMonitor\Entity\MonitorLog;

class DatabaseLogStorage implements LogStorageInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function save(MonitorLog $log): void
    {
        $this->entityManager->persist($log);
        $this->entityManager->flush();
    }

    public function findByRule(string $ruleId, int $limit = 100): array
    {
        return $this->entityManager
            ->getRepository(MonitorLog::class)
            ->findBy(
                ['ruleId' => $ruleId],
                ['timestamp' => 'DESC'],
                $limit
            );
    }

    public function findRecent(int $limit = 100): array
    {
        return $this->entityManager
            ->getRepository(MonitorLog::class)
            ->findBy(
                [],
                ['timestamp' => 'DESC'],
                $limit
            );
    }

    public function cleanup(int $olderThanDays): int
    {
        $date = new \DateTime(sprintf('-%d days', $olderThanDays));

        $qb = $this->entityManager->createQueryBuilder();
        $query = $qb->delete(MonitorLog::class, 'l')
            ->where('l.timestamp < :date')
            ->setParameter('date', $date)
            ->getQuery();

        return $query->execute();
    }

    public function getAvailabilityStats(string $ruleId): array
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('COUNT(l.id) as total, SUM(CASE WHEN l.success = true THEN 1 ELSE 0 END) as success')
           ->from(MonitorLog::class, 'l')
           ->where('l.ruleId = :ruleId')
           ->setParameter('ruleId', $ruleId);

        $result = $qb->getQuery()->getSingleResult();

        return [
            'total' => (int) ($result['total'] ?? 0),
            'success' => (int) ($result['success'] ?? 0),
        ];
    }
}
