<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use SymfonyOpenSystemMonitor\ConditionEvaluator\Traits\ConditionEvaluatorTrait;
use SymfonyOpenSystemMonitor\Core\ConditionEvaluator\ConditionResult;

/**
 * Evaluates the sum of a field's values over a time period.
 *
 * Example: Total revenue in last 24 hours should be > $10,000
 */
class SumValueConditionEvaluator implements ConditionEvaluatorInterface
{
    use ConditionEvaluatorTrait;

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function getName(): string
    {
        return 'sum_value';
    }

    public function evaluate(array $config, mixed $entity = null): ConditionResult
    {
        $entityClass = $config['entity_class'] ?? throw new \InvalidArgumentException('entity_class is required');
        $field = $config['field'] ?? throw new \InvalidArgumentException('field is required for sum_value evaluator');
        $sumField = $config['sum_field'] ?? $field;
        $timePeriod = $config['time_period'] ?? null;
        $threshold = $config['threshold'] ?? 0;
        $operator = $config['operator'] ?? '>';
        $dateField = $config['date_field'] ?? 'createdAt';

        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('SUM(e.'.$sumField.') as total')
            ->from($entityClass, 'e');

        if ($timePeriod) {
            $periodDateTime = $this->createDateTimeFromPeriod($timePeriod);
            $qb->where('e.'.$dateField.' >= :period')
                ->setParameter('period', $periodDateTime);
        }

        $result = $qb->getQuery()->getSingleScalarResult();
        $sumValue = (float) ($result ?? 0);

        $passes = $this->compareValues($sumValue, $operator, $threshold);

        $message = sprintf(
            'Sum of %s.%s %s: %.2f %s %.2f',
            $this->getShortClassName($entityClass),
            $sumField,
            $timePeriod ? "in last {$timePeriod}" : '(all time)',
            $sumValue,
            $operator,
            $threshold
        );

        return new ConditionResult(
            passes: $passes,
            actualValue: $sumValue,
            expectedValue: $threshold,
            message: $message
        );
    }
}
