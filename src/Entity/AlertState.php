<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'monitor_alert_states')]
#[ORM\UniqueConstraint(name: 'UNIQ_alert_rule', columns: ['rule_id'])]
class AlertState
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255, unique: true)]
    private string $ruleId;

    #[ORM\Column(type: 'string', length: 50)]
    private string $currentState = 'ok'; // 'ok', 'warning', 'failure'

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeInterface $lastNotificationAt = null;

    #[ORM\Column(type: 'integer')]
    private int $failureCount = 0;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeInterface $firstFailureAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeInterface $lastCheckAt = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $availability = null;

    #[ORM\Column(type: 'integer')]
    private int $totalChecks = 0;

    #[ORM\Column(type: 'integer')]
    private int $successChecks = 0;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeInterface $lastAvailabilityUpdate = null;

    public function __construct(string $ruleId)
    {
        $this->ruleId = $ruleId;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRuleId(): string
    {
        return $this->ruleId;
    }

    public function getCurrentState(): string
    {
        return $this->currentState;
    }

    public function isOk(): bool
    {
        return 'ok' === $this->currentState;
    }

    public function isWarning(): bool
    {
        return 'warning' === $this->currentState;
    }

    public function isFailure(): bool
    {
        return 'failure' === $this->currentState;
    }

    public function getLastNotificationAt(): ?\DateTimeInterface
    {
        return $this->lastNotificationAt;
    }

    public function getFailureCount(): int
    {
        return $this->failureCount;
    }

    public function getFirstFailureAt(): ?\DateTimeInterface
    {
        return $this->firstFailureAt;
    }

    public function getLastCheckAt(): ?\DateTimeInterface
    {
        return $this->lastCheckAt;
    }

    public function markAsFailure(): void
    {
        $this->currentState = 'failure';
        ++$this->failureCount;
        $this->lastCheckAt = new \DateTimeImmutable();

        if (null === $this->firstFailureAt) {
            $this->firstFailureAt = $this->lastCheckAt;
        }
    }

    public function markAsRecovered(): void
    {
        $this->currentState = 'ok';
        $this->failureCount = 0;
        $this->firstFailureAt = null;
        $this->lastCheckAt = new \DateTimeImmutable();
    }

    public function markNotificationSent(): void
    {
        $this->lastNotificationAt = new \DateTimeImmutable();
    }

    public function shouldRemind(int $intervalSeconds): bool
    {
        if (null === $this->lastNotificationAt) {
            return true;
        }

        $elapsed = (new \DateTimeImmutable())->getTimestamp() - $this->lastNotificationAt->getTimestamp();

        return $elapsed >= $intervalSeconds;
    }

    public function getAvailability(): ?float
    {
        return $this->availability;
    }

    public function getTotalChecks(): int
    {
        return $this->totalChecks;
    }

    public function getSuccessChecks(): int
    {
        return $this->successChecks;
    }

    public function getLastAvailabilityUpdate(): ?\DateTimeInterface
    {
        return $this->lastAvailabilityUpdate;
    }

    /**
     * Increment check counters and update availability.
     */
    public function incrementCheckCount(bool $success): void
    {
        ++$this->totalChecks;
        if ($success) {
            ++$this->successChecks;
        }
        $this->recalculateAvailability();
    }

    /**
     * Recalculate availability percentage.
     */
    public function recalculateAvailability(): void
    {
        if ($this->totalChecks > 0) {
            $this->availability = round(($this->successChecks / $this->totalChecks) * 100, 1);
        } else {
            $this->availability = null;
        }
        $this->lastAvailabilityUpdate = new \DateTimeImmutable();
    }

    /**
     * Set availability stats from external source (e.g., recalculation command).
     */
    public function setAvailabilityStats(int $total, int $success): void
    {
        $this->totalChecks = $total;
        $this->successChecks = $success;
        $this->recalculateAvailability();
    }
}
