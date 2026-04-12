<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\MonitorType;

use SymfonyOpenSystemMonitor\Core\Monitor\MonitorResult;

interface MonitorTypeInterface
{
    /**
     * Get the unique name of this monitor type.
     */
    public function getName(): string;

    /**
     * Execute the monitoring check.
     *
     * @param array<string, mixed> $config Monitor-specific configuration
     *
     * @throws \Exception If monitoring fails
     */
    public function execute(array $config): MonitorResult;

    /**
     * Check if this monitor supports the given type.
     */
    public function supports(string $type): bool;
}
