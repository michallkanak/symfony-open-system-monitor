<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\ConditionEvaluator\Traits;

/**
 * Common functionality for condition evaluators.
 */
trait ConditionEvaluatorTrait
{
    /**
     * Check if this evaluator supports the given type.
     */
    public function supports(string $type): bool
    {
        return $type === $this->getName();
    }

    /**
     * Compare two values using an operator.
     */
    protected function compareValues(mixed $actual, string $operator, mixed $expected): bool
    {
        return match ($operator) {
            '>' => $actual > $expected,
            '>=' => $actual >= $expected,
            '<' => $actual < $expected,
            '<=' => $actual <= $expected,
            '==' => $actual == $expected,
            '===' => $actual === $expected,
            '!=' => $actual != $expected,
            '!==' => $actual !== $expected,
            default => throw new \InvalidArgumentException("Unsupported operator: {$operator}"),
        };
    }

    /**
     * Create DateTime from time period string (e.g., "1 hour", "30 minutes").
     */
    protected function createDateTimeFromPeriod(string $period): \DateTime
    {
        try {
            return new \DateTime('-'.$period);
        } catch (\Exception $e) {
            throw new \InvalidArgumentException("Invalid time period: {$period}", 0, $e);
        }
    }

    /**
     * Generate comparison message.
     */
    protected function generateComparisonMessage(
        string $field,
        mixed $actualValue,
        string $operator,
        mixed $expectedValue,
        bool $passes
    ): string {
        $status = $passes ? 'OK' : 'ALERT';

        return sprintf(
            '[%s] %s: %s %s %s',
            $status,
            $field,
            $actualValue,
            $operator,
            $expectedValue
        );
    }

    /**
     * Validate required config keys.
     *
     * @throws \InvalidArgumentException
     */
    protected function validateConfig(array $config, array $requiredKeys): void
    {
        foreach ($requiredKeys as $key) {
            if (! isset($config[$key])) {
                throw new \InvalidArgumentException("'{$key}' is required");
            }
        }
    }

    /**
     * Get config value with default.
     */
    protected function getConfigValue(array $config, string $key, mixed $default = null): mixed
    {
        return $config[$key] ?? $default;
    }

    /**
     * Format operator for display.
     */
    protected function formatOperator(string $operator): string
    {
        return match ($operator) {
            '>=' => '≥',
            '<=' => '≤',
            '!=' => '≠',
            '!==' => '≢',
            '==' => '=',
            '===' => '≡',
            default => $operator,
        };
    }

    /**
     * Get short class name from fully qualified class name.
     */
    protected function getShortClassName(string $fqcn): string
    {
        $parts = explode('\\', $fqcn);

        return end($parts);
    }

    /**
     * Parse time period string to DateTimeInterface.
     */
    protected function parseTimePeriod(string $timePeriod): \DateTimeInterface
    {
        return new \DateTimeImmutable('-'.$timePeriod);
    }
}
