<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Core;

use SymfonyOpenSystemMonitor\Core\Monitor\MonitorResult;

interface RuleEngineInterface
{
    /**
     * Execute all due monitoring rules (used by cron and request-based monitoring).
     *
     * @return MonitorResult[]
     */
    public function executeAllDueRules(): array;
}
