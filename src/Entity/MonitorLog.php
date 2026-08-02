<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'monitor_logs')]
#[ORM\Index(columns: ['rule_id', 'timestamp'], name: 'idx_rule_timestamp')]
#[ORM\Index(columns: ['timestamp'], name: 'idx_timestamp')]
class MonitorLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    private string $ruleId;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $timestamp;

    #[ORM\Column(type: 'boolean')]
    private bool $success;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $responseTime;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $message;

    #[ORM\Column(type: 'json')]
    private array $metadata = [];

    public function __construct(
        string $ruleId,
        bool $success,
        ?string $message = null,
        ?float $responseTime = null,
        array $metadata = []
    ) {
        $this->ruleId = $ruleId;
        $this->timestamp = new \DateTimeImmutable();
        $this->success = $success;
        $this->message = $message;
        $this->responseTime = $responseTime;
        $this->metadata = $metadata;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRuleId(): string
    {
        return $this->ruleId;
    }

    public function getTimestamp(): \DateTimeImmutable
    {
        return $this->timestamp;
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function getResponseTime(): ?float
    {
        return $this->responseTime;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }
}
