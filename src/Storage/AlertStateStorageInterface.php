<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Storage;

use SymfonyOpenSystemMonitor\Entity\AlertState;

interface AlertStateStorageInterface
{
    /**
     * Get alert state for a rule.
     */
    public function get(string $ruleId): ?AlertState;

    /**
     * Save alert state.
     */
    public function save(AlertState $state): void;

    /**
     * Delete alert state for a rule.
     */
    public function delete(string $ruleId): void;

    /**
     * Check if alert state exists for a rule.
     */
    public function exists(string $ruleId): bool;
}
