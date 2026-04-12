<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use SymfonyOpenSystemMonitor\ConditionEvaluator\Traits\ConditionEvaluatorTrait;
use SymfonyOpenSystemMonitor\Core\ConditionEvaluator\ConditionResult;

/**
 * Checks if at least one entity matching the criteria exists.
 *
 * Example: Check if admin user exists
 */
class ExistsConditionEvaluator implements ConditionEvaluatorInterface
{
    use ConditionEvaluatorTrait;

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function getName(): string
    {
        return 'exists';
    }

    public function evaluate(array $config, mixed $entity = null): ConditionResult
    {
        $entityClass = $config['entity_class'] ?? throw new \InvalidArgumentException('entity_class is required');
        $conditions = $config['conditions'] ?? [];
        $shouldExist = $config['should_exist'] ?? true;

        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('COUNT(e.id)')
            ->from($entityClass, 'e');

        // Apply conditions
        $paramIndex = 0;
        foreach ($conditions as $field => $value) {
            $paramName = 'param'.$paramIndex++;
            $qb->andWhere("e.{$field} = :{$paramName}")
                ->setParameter($paramName, $value);
        }

        $count = (int) $qb->getQuery()->getSingleScalarResult();
        $exists = $count > 0;

        $passes = ($exists === $shouldExist);

        $conditionStr = empty($conditions)
            ? 'any'
            : implode(', ', array_map(
                fn ($k, $v) => "{$k}={$v}",
                array_keys($conditions),
                array_values($conditions)
            ));

        $message = sprintf(
            '%s with %s %s (found: %d)',
            $this->getShortClassName($entityClass),
            $conditionStr,
            $shouldExist ? 'should exist' : 'should not exist',
            $count
        );

        return new ConditionResult(
            passes: $passes,
            actualValue: $exists ? 1 : 0,
            expectedValue: $shouldExist ? 1 : 0,
            message: $message
        );
    }

    private function getShortClassName(string $fqcn): string
    {
        $parts = explode('\\', $fqcn);

        return end($parts);
    }
}
