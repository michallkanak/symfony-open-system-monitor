<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\RateLimit;

/**
 * Rate limiter for notifications to prevent spam.
 */
class NotificationRateLimiter
{
    private array $counters = [];
    private string $cacheDir;

    public function __construct(
        private array $limits = [], // ['channel' => limit_per_hour]
        ?string $cacheDir = null
    ) {
        $this->cacheDir = $cacheDir ?? sys_get_temp_dir().'/monitor_rate_limits';

        // Default limits
        $this->limits = array_merge([
            'email' => 500,
            'telegram' => 100,
            'slack' => 100,
            'discord' => 100,
            'webhook' => 100,
            'sms' => 50,
        ], $this->limits);

        $this->loadCounters();
    }

    /**
     * Check if notification can be sent.
     */
    public function canSend(string $channel, string $ruleName): bool
    {
        $limit = $this->limits[$channel] ?? 1000;
        $key = $this->getKey($channel, $ruleName);

        $this->cleanupExpired();

        $count = $this->counters[$key]['count'] ?? 0;

        return $count < $limit;
    }

    /**
     * Record a notification send.
     */
    public function recordSend(string $channel, string $ruleName): void
    {
        $key = $this->getKey($channel, $ruleName);
        $now = time();

        if (! isset($this->counters[$key])) {
            $this->counters[$key] = [
                'count' => 0,
                'window_start' => $now,
            ];
        }

        ++$this->counters[$key]['count'];
        $this->saveCounters();
    }

    /**
     * Get remaining quota.
     */
    public function getRemainingQuota(string $channel, string $ruleName): int
    {
        $limit = $this->limits[$channel] ?? 1000;
        $key = $this->getKey($channel, $ruleName);
        $count = $this->counters[$key]['count'] ?? 0;

        return (int) max(0, $limit - $count);
    }

    /**
     * Reset counter for specific channel/rule.
     */
    public function reset(string $channel, string $ruleName): void
    {
        $key = $this->getKey($channel, $ruleName);
        unset($this->counters[$key]);
        $this->saveCounters();
    }

    /**
     * Reset all counters.
     */
    public function resetAll(): void
    {
        $this->counters = [];
        $this->saveCounters();
    }

    /**
     * Get current counter value.
     */
    public function getCurrentCount(string $channel, string $ruleName): int
    {
        $key = $this->getKey($channel, $ruleName);

        return $this->counters[$key]['count'] ?? 0;
    }

    /**
     * Clean up expired counters (older than 1 hour).
     */
    private function cleanupExpired(): void
    {
        $now = time();
        $windowDuration = 3600; // 1 hour

        foreach ($this->counters as $key => $data) {
            if (($now - $data['window_start']) > $windowDuration) {
                unset($this->counters[$key]);
            }
        }

        $this->saveCounters();
    }

    /**
     * Generate cache key.
     */
    private function getKey(string $channel, string $ruleName): string
    {
        return md5("{$channel}:{$ruleName}");
    }

    /**
     * Load counters from cache.
     */
    private function loadCounters(): void
    {
        if (! is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0777, true);
        }

        $file = $this->cacheDir.'/rate_limits.json';

        if (file_exists($file)) {
            $content = file_get_contents($file);
            if (false !== $content) {
                $data = json_decode($content, true);
                if (is_array($data)) {
                    $this->counters = $data;
                }
            }
        }
    }

    /**
     * Save counters to cache.
     */
    private function saveCounters(): void
    {
        if (! is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0777, true);
        }

        $file = $this->cacheDir.'/rate_limits.json';
        file_put_contents($file, json_encode($this->counters));
    }
}
