<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Core\Monitor;

class MonitorResult
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        private bool $success,
        private string $message,
        private ?float $responseTime = null,
        private array $metadata = []
    ) {
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getResponseTime(): ?float
    {
        return $this->responseTime;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function addMetadata(string $key, mixed $value): void
    {
        $this->metadata[$key] = $value;
    }
}
