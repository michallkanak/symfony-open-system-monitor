<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use SymfonyOpenSystemMonitor\ConditionEvaluator\Traits\ConditionEvaluatorTrait;
use SymfonyOpenSystemMonitor\Core\ConditionEvaluator\ConditionResult;

/**
 * Evaluates minimum or maximum value of a field.
 *
 * Example: Maximum order value in last hour should be < $50,000
 */
class MinMaxValueConditionEvaluator implements ConditionEvaluatorInterface
{
    use ConditionEvaluatorTrait;

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function getName(): string
    {
        return 'min_max_value';
    }

    public function evaluate(array $config, mixed $entity = null): ConditionResult
    {
        $entityClass = $config['entity_class'] ?? throw new \InvalidArgumentException('entity_class is required');
        $field = $config['field'] ?? throw new \InvalidArgumentException('field is required');
        $aggregation = $config['aggregation'] ?? 'max';
        $timePeriod = $config['time_period'] ?? null;
        $threshold = $config['threshold'] ?? 0;
        $operator = $config['operator'] ?? '>';
        $dateField = $config['date_field'] ?? 'createdAt';

        if (! in_array($aggregation, ['min', 'max'])) {
            throw new \InvalidArgumentException("aggregation must be 'min' or 'max'");
        }

        $function = strtoupper($aggregation);
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select("{$function}(e.{$field}) as value")
            ->from($entityClass, 'e');

        if ($timePeriod) {
            $periodDateTime = $this->createDateTimeFromPeriod($timePeriod);
            $qb->where('e.'.$dateField.' >= :period')
                ->setParameter('period', $periodDateTime);
        }

        $result = $qb->getQuery()->getSingleScalarResult();
        $value = (float) ($result ?? 0);

        $passes = $this->compareValues($value, $operator, $threshold);

        $message = sprintf(
            '%s of %s.%s %s: %.2f %s %.2f',
            ucfirst($aggregation),
            $this->getShortClassName($entityClass),
            $field,
            $timePeriod ? "in last {$timePeriod}" : '(all time)',
            $value,
            $operator,
            $threshold
        );

        return new ConditionResult(
            passes: $passes,
            actualValue: $value,
            expectedValue: $threshold,
            message: $message
        );
    }
}
