<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Core\Scheduler;

use Cron\CronExpression;

class CronScheduler
{
    /**
     * Check if a rule should run at the given time.
     */
    public function shouldRun(string $cronExpression, ?\DateTimeInterface $at = null): bool
    {
        $at = $at ?? new \DateTime();
        $cron = new CronExpression($cronExpression);

        return $cron->isDue($at);
    }

    /**
     * Get next run time for a cron expression.
     */
    public function getNextRunTime(string $cronExpression): \DateTimeInterface
    {
        $cron = new CronExpression($cronExpression);

        return $cron->getNextRunDate();
    }

    /**
     * Parse and validate cron expression.
     */
    public function isValidExpression(string $cronExpression): bool
    {
        try {
            new CronExpression($cronExpression);

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
