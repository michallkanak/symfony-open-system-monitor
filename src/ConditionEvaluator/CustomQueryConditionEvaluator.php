<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use SymfonyOpenSystemMonitor\ConditionEvaluator\Traits\ConditionEvaluatorTrait;
use SymfonyOpenSystemMonitor\Core\ConditionEvaluator\ConditionResult;

/**
 * Executes custom DQL query and compares result to threshold.
 *
 * Example: Custom complex query that returns a scalar result
 */
class CustomQueryConditionEvaluator implements ConditionEvaluatorInterface
{
    use ConditionEvaluatorTrait;

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function getName(): string
    {
        return 'custom_query';
    }

    public function evaluate(array $config, mixed $entity = null): ConditionResult
    {
        $dql = $config['dql'] ?? throw new \InvalidArgumentException('dql query is required');
        $parameters = $config['parameters'] ?? [];
        $threshold = $config['threshold'] ?? 0;
        $operator = $config['operator'] ?? '>';
        $description = $config['description'] ?? 'Custom query';

        $query = $this->entityManager->createQuery($dql);

        // Bind parameters
        foreach ($parameters as $name => $value) {
            // Handle special values like dates
            if (is_string($value) && preg_match('/^-\d+\s+(hour|day|week|month)s?$/', $value)) {
                $value = new \DateTime($value);
            }
            $query->setParameter($name, $value);
        }

        try {
            $result = $query->getSingleScalarResult();
            $actualValue = is_numeric($result) ? (float) $result : 0;
        } catch (\Exception $e) {
            return new ConditionResult(
                passes: false,
                actualValue: null,
                expectedValue: $threshold,
                message: "Query failed: {$e->getMessage()}"
            );
        }

        $passes = $this->compareValues($actualValue, $operator, $threshold);

        $message = sprintf(
            '%s: %.2f %s %.2f',
            $description,
            $actualValue,
            $operator,
            $threshold
        );

        return new ConditionResult(
            passes: $passes,
            actualValue: $actualValue,
            expectedValue: $threshold,
            message: $message
        );
    }
}
