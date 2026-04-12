<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Core\Notification;

class Notification
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        private string $title,
        private string $message,
        private string $ruleName,
        private string $status,
        private array $metadata = []
    ) {
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getRuleName(): string
    {
        return $this->ruleName;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isSuccess(): bool
    {
        return 'success' === $this->status;
    }

    public function isFailure(): bool
    {
        return 'failure' === $this->status;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }
}
