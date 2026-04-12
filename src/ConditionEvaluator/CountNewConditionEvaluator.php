<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use SymfonyOpenSystemMonitor\ConditionEvaluator\Traits\ConditionEvaluatorTrait;
use SymfonyOpenSystemMonitor\Core\ConditionEvaluator\ConditionResult;

class CountNewConditionEvaluator implements ConditionEvaluatorInterface
{
    use ConditionEvaluatorTrait;

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function getName(): string
    {
        return 'count_new';
    }

    public function evaluate(array $config, mixed $entity = null): ConditionResult
    {
        $entityClass = $config['entity_class'] ?? throw new \InvalidArgumentException('entity_class is required');
        $field = $config['field'] ?? 'createdAt';
        $timePeriod = $config['time_period'] ?? '1 hour';
        $operator = $config['operator'] ?? '>';
        $threshold = $config['threshold'] ?? throw new \InvalidArgumentException('threshold is required');

        $since = $this->parseTimePeriod($timePeriod);

        $qb = $this->entityManager->createQueryBuilder();
        $count = $qb->select('COUNT(e.id)')
            ->from($entityClass, 'e')
            ->where("e.{$field} > :since")
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();

        $passes = $this->evaluateOperator((int) $count, $operator, $threshold);

        return new ConditionResult(
            passes: $passes,
            actualValue: $count,
            expectedValue: $threshold,
            message: sprintf(
                'Found %d new records in last %s (threshold: %s %d)',
                $count,
                $timePeriod,
                $operator,
                $threshold
            )
        );
    }

    private function parseTimePeriod(string $timePeriod): \DateTimeInterface
    {
        return new \DateTimeImmutable('-'.$timePeriod);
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
