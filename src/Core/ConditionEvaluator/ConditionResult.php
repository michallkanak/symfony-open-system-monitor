<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Core\ConditionEvaluator;

class ConditionResult
{
    public function __construct(
        private bool $passes,
        private mixed $actualValue,
        private mixed $expectedValue,
        private string $message
    ) {
    }

    public function passes(): bool
    {
        return $this->passes;
    }

    public function getActualValue(): mixed
    {
        return $this->actualValue;
    }

    public function getExpectedValue(): mixed
    {
        return $this->expectedValue;
    }

    public function getMessage(): string
    {
        return $this->message;
    }
}
