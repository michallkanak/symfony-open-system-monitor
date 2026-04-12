<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\ConditionEvaluator;

use SymfonyOpenSystemMonitor\Core\ConditionEvaluator\ConditionResult;

interface ConditionEvaluatorInterface
{
    /**
     * Get the unique name of this evaluator.
     */
    public function getName(): string;

    /**
     * Evaluate the condition.
     *
     * @param array<string, mixed> $config Condition configuration
     * @param mixed|null           $entity Optional entity context
     *
     * @throws \Exception If evaluation fails
     */
    public function evaluate(array $config, mixed $entity = null): ConditionResult;

    /**
     * Check if this evaluator supports the given type.
     */
    public function supports(string $type): bool;
}
