<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use SymfonyOpenSystemMonitor\ConditionEvaluator\Traits\ConditionEvaluatorTrait;
use SymfonyOpenSystemMonitor\Core\ConditionEvaluator\ConditionResult;

class PercentageChangeConditionEvaluator implements ConditionEvaluatorInterface
{
    use ConditionEvaluatorTrait;

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function getName(): string
    {
        return 'percentage_change';
    }

    public function evaluate(array $config, mixed $entity = null): ConditionResult
    {
        $entityClass = $config['entity_class'] ?? throw new \InvalidArgumentException('entity_class is required');
        $field = $config['field'] ?? 'createdAt';
        $timePeriod = $config['time_period'] ?? '1 hour';
        $operator = $config['operator'] ?? '>';
        $threshold = $config['threshold'] ?? throw new \InvalidArgumentException('threshold is required');

        // Get count for current period
        $currentSince = new \DateTimeImmutable('-'.$timePeriod);
        $currentCount = $this->getCount($entityClass, $field, $currentSince);

        // Get count for previous period (same duration, but earlier)
        $previousEnd = $currentSince;
        $previousStart = $this->calculatePreviousPeriodStart($timePeriod);
        $previousCount = $this->getCount($entityClass, $field, $previousStart, $previousEnd);

        // Calculate percentage change
        $percentageChange = 0;
        if ($previousCount > 0) {
            $percentageChange = (($currentCount - $previousCount) / $previousCount) * 100;
        } elseif ($currentCount > 0) {
            $percentageChange = 100; // Infinite increase
        }

        $passes = $this->compareValues($percentageChange, $operator, (float) $threshold);

        return new ConditionResult(
            passes: $passes,
            actualValue: $percentageChange,
            expectedValue: $threshold,
            message: sprintf(
                'Percentage change: %.1f%% (current: %d, previous: %d, threshold: %s %.1f%%)',
                $percentageChange,
                $currentCount,
                $previousCount,
                $operator,
                $threshold
            )
        );
    }

    private function getCount(
        string $entityClass,
        string $field,
        \DateTimeInterface $since,
        ?\DateTimeInterface $until = null
    ): int {
        assert(class_exists($entityClass), sprintf('Entity class "%s" does not exist.', $entityClass));
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('COUNT(e.id)')
            ->from($entityClass, 'e')
            ->where("e.{$field} > :since")
            ->setParameter('since', $since);

        if (null !== $until) {
            $qb->andWhere("e.{$field} <= :until")
               ->setParameter('until', $until);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    private function calculatePreviousPeriodStart(string $timePeriod): \DateTimeInterface
    {
        // Parse time period and double it to get previous period start
        // E.g., "1 hour" -> go back 2 hours
        return new \DateTimeImmutable('-'.$timePeriod.' -'.$timePeriod);
    }
}
