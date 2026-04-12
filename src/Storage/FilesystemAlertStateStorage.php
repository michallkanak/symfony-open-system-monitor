<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Storage;

use SymfonyOpenSystemMonitor\Entity\AlertState;

class FilesystemAlertStateStorage implements AlertStateStorageInterface
{
    private string $alertStatePath;

    public function __construct(string $alertStatePath)
    {
        $this->alertStatePath = rtrim($alertStatePath, '/');

        if (! is_dir($this->alertStatePath)) {
            mkdir($this->alertStatePath, 0755, true);
        }
    }

    public function get(string $ruleId): ?AlertState
    {
        $filename = $this->getFilename($ruleId);

        if (! file_exists($filename)) {
            return null;
        }

        $content = file_get_contents($filename);
        if (false === $content) {
            return null;
        }

        $data = json_decode($content, true);
        if (! is_array($data)) {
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

        if (isset($data['last_notification_at'])) {
            $prop = $reflection->getProperty('lastNotificationAt');
            $prop->setAccessible(true);
            $prop->setValue($state, new \DateTimeImmutable($data['last_notification_at']));
        }

        if (isset($data['failure_count'])) {
            $prop = $reflection->getProperty('failureCount');
            $prop->setAccessible(true);
            $prop->setValue($state, $data['failure_count']);
        }

        if (isset($data['first_failure_at'])) {
            $prop = $reflection->getProperty('firstFailureAt');
            $prop->setAccessible(true);
            $prop->setValue($state, new \DateTimeImmutable($data['first_failure_at']));
        }

        if (isset($data['last_check_at'])) {
            $prop = $reflection->getProperty('lastCheckAt');
            $prop->setAccessible(true);
            $prop->setValue($state, new \DateTimeImmutable($data['last_check_at']));
        }

        return $state;
    }

    public function save(AlertState $state): void
    {
        $filename = $this->getFilename($state->getRuleId());

        $data = [
            'rule_id' => $state->getRuleId(),
            'current_state' => $state->getCurrentState(),
            'last_notification_at' => $state->getLastNotificationAt()?->format('c'),
            'failure_count' => $state->getFailureCount(),
            'first_failure_at' => $state->getFirstFailureAt()?->format('c'),
            'last_check_at' => $state->getLastCheckAt()?->format('c'),
        ];

        file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT));
    }

    public function exists(string $ruleId): bool
    {
        return file_exists($this->getFilename($ruleId));
    }

    public function delete(string $ruleId): void
    {
        $filename = $this->getFilename($ruleId);
        if (file_exists($filename)) {
            unlink($filename);
        }
    }

    private function getFilename(string $ruleId): string
    {
        return sprintf('%s/alert_%s.json', $this->alertStatePath, $ruleId);
    }
}
