<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use SymfonyOpenSystemMonitor\ConditionEvaluator\Traits\ConditionEvaluatorTrait;
use SymfonyOpenSystemMonitor\Core\ConditionEvaluator\ConditionResult;

class DistinctCountConditionEvaluator implements ConditionEvaluatorInterface
{
    use ConditionEvaluatorTrait;

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function getName(): string
    {
        return 'distinct_count';
    }

    public function evaluate(array $config, mixed $entity = null): ConditionResult
    {
        $entityClass = $config['entity_class'] ?? throw new \InvalidArgumentException('entity_class is required');
        $field = $config['field'] ?? throw new \InvalidArgumentException('field is required');
        $timePeriod = $config['time_period'] ?? null;
        $operator = $config['operator'] ?? '>';
        $threshold = $config['threshold'] ?? throw new \InvalidArgumentException('threshold is required');
        $dateField = $config['date_field'] ?? 'createdAt';

        $qb = $this->entityManager->createQueryBuilder();
        $qb->select("COUNT(DISTINCT e.{$field})")
            ->from($entityClass, 'e');

        if (null !== $timePeriod) {
            $since = new \DateTimeImmutable('-'.$timePeriod);
            $qb->where("e.{$dateField} > :since")
               ->setParameter('since', $since);
        }

        $count = (int) $qb->getQuery()->getSingleScalarResult();

        $passes = $this->compareValues($count, $operator, $threshold);

        return new ConditionResult(
            passes: $passes,
            actualValue: $count,
            expectedValue: $threshold,
            message: sprintf(
                'Distinct %s count: %d (threshold: %s %d)%s',
                $field,
                $count,
                $operator,
                $threshold,
                $timePeriod ? " in last {$timePeriod}" : ''
            )
        );
    }
}
