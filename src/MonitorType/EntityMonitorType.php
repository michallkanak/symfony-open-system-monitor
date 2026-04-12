<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\MonitorType;

use SymfonyOpenSystemMonitor\ConditionEvaluator\ConditionEvaluatorInterface;
use SymfonyOpenSystemMonitor\Core\Monitor\MonitorResult;

class EntityMonitorType implements MonitorTypeInterface
{
    /** @var array<ConditionEvaluatorInterface> */
    private array $evaluators = [];

    public function __construct(iterable $evaluators = [])
    {
        foreach ($evaluators as $evaluator) {
            $this->evaluators[$evaluator->getName()] = $evaluator;
        }
    }

    public function getName(): string
    {
        return 'entity';
    }

    public function supports(string $type): bool
    {
        return 'entity' === $type;
    }

    public function execute(array $config): MonitorResult
    {
        $entityClass = $config['entity_class'] ?? throw new \InvalidArgumentException('entity_class is required');
        $conditions = $config['conditions'] ?? throw new \InvalidArgumentException('conditions are required');

        if (! is_array($conditions)) {
            throw new \InvalidArgumentException('conditions must be an array');
        }

        $startTime = microtime(true);
        $allPassed = true;
        $messages = [];
        $metadata = ['entity_class' => $entityClass];

        foreach ($conditions as $condition) {
            $type = $condition['type'] ?? throw new \InvalidArgumentException('condition type is required');

            if (! isset($this->evaluators[$type])) {
                throw new \RuntimeException(sprintf('Condition evaluator "%s" not found', $type));
            }

            $evaluator = $this->evaluators[$type];

            // Add entity_class to condition config if not present
            if (! isset($condition['entity_class'])) {
                $condition['entity_class'] = $entityClass;
            }

            $result = $evaluator->evaluate($condition);

            if (! $result->passes()) {
                $allPassed = false;
            }

            $messages[] = $result->getMessage();
            $metadata['conditions'][] = [
                'type' => $type,
                'passed' => $result->passes(),
                'actual' => $result->getActualValue(),
                'expected' => $result->getExpectedValue(),
            ];
        }

        $responseTime = (microtime(true) - $startTime) * 1000;

        return new MonitorResult(
            success: $allPassed,
            message: implode('; ', $messages),
            responseTime: $responseTime,
            metadata: $metadata
        );
    }
}
