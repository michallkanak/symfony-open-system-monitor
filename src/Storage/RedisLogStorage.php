<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Storage;

use Predis\ClientInterface;
use SymfonyOpenSystemMonitor\Entity\MonitorLog;

class RedisLogStorage implements LogStorageInterface
{
    private string $keyPrefix;

    public function __construct(
        private ClientInterface $redis,
        string $keyPrefix = 'monitor:',
        private int $ttl = 2592000 // 30 days
    ) {
        $this->keyPrefix = $keyPrefix;
    }

    public function save(MonitorLog $log): void
    {
        $key = $this->getLogKey($log->getRuleId());
        $score = $log->getTimestamp()->getTimestamp();

        $data = [
            'rule_id' => $log->getRuleId(),
            'timestamp' => $log->getTimestamp()->format('c'),
            'success' => $log->isSuccess(),
            'response_time' => $log->getResponseTime(),
            'message' => $log->getMessage(),
            'metadata' => $log->getMetadata(),
        ];

        // Store in sorted set by timestamp (Predis ClientInterface: zadd(key, [member => score]))
        $this->redis->zadd($key, [json_encode($data) => $score]);
        $this->redis->expire($key, $this->ttl);
    }

    public function findByRule(string $ruleId, int $limit = 100): array
    {
        $key = $this->getLogKey($ruleId);

        // Get latest entries (highest scores = newest)
        $results = $this->redis->zrevrange($key, 0, $limit - 1);

        return array_map(fn ($item) => $this->deserializeLog($item), $results);
    }

    public function findRecent(int $limit = 100): array
    {
        // Get all log keys
        $keys = $this->redis->keys($this->keyPrefix.'logs:*');

        if (empty($keys)) {
            return [];
        }

        $allLogs = [];

        foreach ($keys as $key) {
            $results = $this->redis->zrevrange($key, 0, $limit - 1);
            foreach ($results as $item) {
                $allLogs[] = $this->deserializeLog($item);
            }
        }

        // Sort by timestamp descending
        usort(
            $allLogs,
            fn ($a, $b) => $b->getTimestamp()->getTimestamp() <=> $a->getTimestamp()->getTimestamp()
        );

        return array_slice($allLogs, 0, $limit);
    }

    public function cleanup(int $olderThanDays): int
    {
        $threshold = time() - ($olderThanDays * 86400);
        $keys = $this->redis->keys($this->keyPrefix.'logs:*');
        $deleted = 0;

        foreach ($keys as $key) {
            $count = $this->redis->zremrangebyscore($key, 0, $threshold);
            $deleted += $count;
        }

        return $deleted;
    }

    private function getLogKey(string $ruleId): string
    {
        return $this->keyPrefix.'logs:'.$ruleId;
    }

    private function deserializeLog(string $json): MonitorLog
    {
        $data = json_decode($json, true);

        return new MonitorLog(
            ruleId: $data['rule_id'],
            success: $data['success'],
            message: $data['message'] ?? null,
            responseTime: $data['response_time'] ?? null,
            metadata: $data['metadata'] ?? []
        );
    }

    public function getAvailabilityStats(string $ruleId): array
    {
        $key = $this->getLogKey($ruleId);

        // Get total count from sorted set
        $total = $this->redis->zcard($key);

        if (0 === $total) {
            return ['total' => 0, 'success' => 0];
        }

        // For Redis we need to scan entries - get all and count success
        // This could be optimized with a separate counter key for very large sets
        $entries = $this->redis->zrange($key, 0, -1);
        $success = 0;

        foreach ($entries as $entry) {
            $data = json_decode($entry, true);
            if (! empty($data['success'])) {
                ++$success;
            }
        }

        return ['total' => $total, 'success' => $success];
    }
}
