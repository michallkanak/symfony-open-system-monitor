<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Storage;

use Predis\ClientInterface;
use SymfonyOpenSystemMonitor\Entity\AlertState;

class RedisAlertStateStorage implements AlertStateStorageInterface
{
    private string $keyPrefix;

    public function __construct(
        private ClientInterface $redis,
        string $keyPrefix = 'monitor:'
    ) {
        $this->keyPrefix = $keyPrefix;
    }

    public function get(string $ruleId): ?AlertState
    {
        $key = $this->getAlertKey($ruleId);
        $data = $this->redis->hgetall($key);

        if (empty($data)) {
            return null;
        }

        $state = new AlertState($ruleId);

        // Use reflection to set private properties
        $reflection = new \ReflectionClass($state);

        if (isset($data['current_state'])) {
            $prop = $reflection->getProperty('currentState');
            $prop->setAccessible(true);
            $prop->setValue($state, $data['current_state']);
        }

        if (isset($data['last_notification_at']) && $data['last_notification_at']) {
            $prop = $reflection->getProperty('lastNotificationAt');
            $prop->setAccessible(true);
            $prop->setValue($state, new \DateTimeImmutable($data['last_notification_at']));
        }

        if (isset($data['failure_count'])) {
            $prop = $reflection->getProperty('failureCount');
            $prop->setAccessible(true);
            $prop->setValue($state, (int) $data['failure_count']);
        }

        if (isset($data['first_failure_at']) && $data['first_failure_at']) {
            $prop = $reflection->getProperty('firstFailureAt');
            $prop->setAccessible(true);
            $prop->setValue($state, new \DateTimeImmutable($data['first_failure_at']));
        }

        if (isset($data['last_check_at']) && $data['last_check_at']) {
            $prop = $reflection->getProperty('lastCheckAt');
            $prop->setAccessible(true);
            $prop->setValue($state, new \DateTimeImmutable($data['last_check_at']));
        }

        return $state;
    }

    public function save(AlertState $state): void
    {
        $key = $this->getAlertKey($state->getRuleId());

        $data = [
            'rule_id' => $state->getRuleId(),
            'current_state' => $state->getCurrentState(),
            'last_notification_at' => $state->getLastNotificationAt()?->format('c') ?? '',
            'failure_count' => $state->getFailureCount(),
            'first_failure_at' => $state->getFirstFailureAt()?->format('c') ?? '',
            'last_check_at' => $state->getLastCheckAt()?->format('c') ?? '',
        ];

        $this->redis->hmset($key, $data);
    }

    public function exists(string $ruleId): bool
    {
        $key = $this->getAlertKey($ruleId);

        return $this->redis->exists($key) > 0;
    }

    public function delete(string $ruleId): void
    {
        $key = $this->getAlertKey($ruleId);
        $this->redis->del($key);
    }

    private function getAlertKey(string $ruleId): string
    {
        return $this->keyPrefix.'alert:'.$ruleId;
    }
}
