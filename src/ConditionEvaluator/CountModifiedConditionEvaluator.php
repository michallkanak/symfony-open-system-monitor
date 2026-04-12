<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use SymfonyOpenSystemMonitor\ConditionEvaluator\Traits\ConditionEvaluatorTrait;
use SymfonyOpenSystemMonitor\Core\ConditionEvaluator\ConditionResult;

class CountModifiedConditionEvaluator implements ConditionEvaluatorInterface
{
    use ConditionEvaluatorTrait;

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function getName(): string
    {
        return 'count_modified';
    }

    public function evaluate(array $config, mixed $entity = null): ConditionResult
    {
        $entityClass = $config['entity_class'] ?? throw new \InvalidArgumentException('entity_class is required');
        $field = $config['field'] ?? 'updatedAt';
        $timePeriod = $config['time_period'] ?? '1 hour';
        $operator = $config['operator'] ?? '>';
        $threshold = $config['threshold'] ?? throw new \InvalidArgumentException('threshold is required');
        $excludeNew = $config['exclude_new'] ?? false;

        $since = new \DateTimeImmutable('-'.$timePeriod);

        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('COUNT(e.id)')
            ->from($entityClass, 'e')
            ->where("e.{$field} > :since")
            ->setParameter('since', $since);

        // Exclude newly created records if requested
        if ($excludeNew && property_exists($entityClass, 'createdAt')) {
            $qb->andWhere('e.createdAt <= :since');
        }

        $count = (int) $qb->getQuery()->getSingleScalarResult();

        $passes = $this->evaluateOperator($count, $operator, $threshold);

        return new ConditionResult(
            passes: $passes,
            actualValue: $count,
            expectedValue: $threshold,
            message: sprintf(
                'Found %d modified records in last %s (threshold: %s %d)',
                $count,
                $timePeriod,
                $operator,
                $threshold
            )
        );
    }

    private function evaluateOperator(int $actual, string $operator, int $expected): bool
    {
        return match ($operator) {
            '>' => $actual > $expected,
            '>=' => $actual >= $expected,
            '<' => $actual < $expected,
            '<=' => $actual <= $expected,
            '==' => $actual == $expected,
            '!=' => $actual != $expected,
            default => throw new \InvalidArgumentException("Unknown operator: {$operator}")
        };
    }
}
