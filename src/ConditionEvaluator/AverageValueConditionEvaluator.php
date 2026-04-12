<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use SymfonyOpenSystemMonitor\ConditionEvaluator\Traits\ConditionEvaluatorTrait;
use SymfonyOpenSystemMonitor\Core\ConditionEvaluator\ConditionResult;

class AverageValueConditionEvaluator implements ConditionEvaluatorInterface
{
    use ConditionEvaluatorTrait;

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function getName(): string
    {
        return 'average_value';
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
        $qb->select("AVG(e.{$field})")
            ->from($entityClass, 'e');

        if (null !== $timePeriod) {
            $since = new \DateTimeImmutable('-'.$timePeriod);
            $qb->where("e.{$dateField} > :since")
               ->setParameter('since', $since);
        }

        $average = $qb->getQuery()->getSingleScalarResult();
        $average = null !== $average ? (float) $average : 0.0;

        $passes = $this->compareValues($average, $operator, (float) $threshold);

        return new ConditionResult(
            passes: $passes,
            actualValue: $average,
            expectedValue: $threshold,
            message: sprintf(
                'Average %s: %.2f (threshold: %s %.2f)%s',
                $field,
                $average,
                $operator,
                $threshold,
                $timePeriod ? " in last {$timePeriod}" : ''
            )
        );
    }
}
