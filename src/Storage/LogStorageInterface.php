<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Storage;

use SymfonyOpenSystemMonitor\Entity\MonitorLog;

interface LogStorageInterface
{
    /**
     * Save a monitor log entry.
     */
    public function save(MonitorLog $log): void;

    /**
     * Find logs for a specific rule.
     *
     * @return array<MonitorLog>
     */
    public function findByRule(string $ruleId, int $limit = 100): array;

    /**
     * Find recent logs across all rules.
     *
     * @return array<MonitorLog>
     */
    public function findRecent(int $limit = 100): array;

    /**
     * Clean up old log entries.
     *
     * @return int Number of deleted entries
     */
    public function cleanup(int $olderThanDays): int;

    /**
     * Get availability statistics for a rule.
     *
     * @return array{total: int, success: int}
     */
    public function getAvailabilityStats(string $ruleId): array;
}
