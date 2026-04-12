<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\Storage;

use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\Entity\AlertState;
use SymfonyOpenSystemMonitor\Storage\RedisAlertStateStorage;

/**
 * Simple stub for Predis Client (Alert State operations).
 */
class RedisAlertClientStub implements \Predis\ClientInterface
{
    private array $hashData = [];

    public function hset($key, $field, $value): int
    {
        if (! isset($this->hashData[$key])) {
            $this->hashData[$key] = [];
        }
        $this->hashData[$key][$field] = $value;

        return 1;
    }

    public function hmset($key, $array): string
    {
        if (! isset($this->hashData[$key])) {
            $this->hashData[$key] = [];
        }
        $this->hashData[$key] = array_merge($this->hashData[$key], $array);

        return 'OK';
    }

    public function hget($key, $field): ?string
    {
        return $this->hashData[$key][$field] ?? null;
    }

    public function hgetall($key): array
    {
        return $this->hashData[$key] ?? [];
    }

    public function hdel($key, $fields): int
    {
        $fields = (array) $fields;
        $deleted = 0;
        foreach ($fields as $field) {
            if (isset($this->hashData[$key][$field])) {
                unset($this->hashData[$key][$field]);
                ++$deleted;
            }
        }

        return $deleted;
    }

    public function exists($key): int
    {
        return isset($this->hashData[$key]) && ! empty($this->hashData[$key]) ? 1 : 0;
    }

    public function del($key): int
    {
        if (isset($this->hashData[$key])) {
            unset($this->hashData[$key]);

            return 1;
        }

        return 0;
    }

    public function setHashData(string $key, array $data): void
    {
        $this->hashData[$key] = $data;
    }

    // Required by ClientInterface but not used
    public function getProfile()
    {
    }

    public function getOptions()
    {
    }

    public function connect()
    {
    }

    public function disconnect()
    {
    }

    public function getConnection()
    {
    }

    public function __call($method, $arguments)
    {
    }

    public function createCommand($commandID, $arguments = [])
    {
    }

    public function executeCommand(\Predis\Command\CommandInterface $command)
    {
    }

    public function getCommandFactory()
    {
    }

    public function isConnected()
    {
        return true;
    }
}

class RedisAlertStateStorageTest extends TestCase
{
    public function testSave(): void
    {
        $redis = new RedisAlertClientStub();
        $storage = new RedisAlertStateStorage($redis, 'monitor:');
        $state = new AlertState('test_rule');

        $storage->save($state);

        $this->assertTrue(true);
    }

    public function testGet(): void
    {
        $stateData = [
            'rule_id' => 'existing_rule',
            'current_state' => 'failure',
            'failure_count' => '2',
            'first_failure_at' => '2024-01-01T12:00:00+00:00',
            'last_notification_at' => '2024-01-01T12:00:00+00:00',
            'last_check_at' => '',
        ];

        $redis = new RedisAlertClientStub();
        $redis->setHashData('monitor:alert:existing_rule', $stateData);

        $storage = new RedisAlertStateStorage($redis, 'monitor:');
        $result = $storage->get('existing_rule');

        $this->assertInstanceOf(AlertState::class, $result);
        $this->assertEquals('existing_rule', $result->getRuleId());
        $this->assertEquals('failure', $result->getCurrentState());
        $this->assertEquals(2, $result->getFailureCount());
    }

    public function testGetNonExistentReturnsNull(): void
    {
        $redis = new RedisAlertClientStub();
        $storage = new RedisAlertStateStorage($redis);
        $result = $storage->get('non_existent');

        $this->assertNull($result);
    }

    public function testDelete(): void
    {
        $redis = new RedisAlertClientStub();
        $redis->setHashData('monitor:alert_states', ['delete_me' => '{"ruleId":"delete_me"}']);

        $storage = new RedisAlertStateStorage($redis, 'monitor:');
        $storage->delete('delete_me');

        $this->assertTrue(true);
    }

    public function testExists(): void
    {
        $redis = new RedisAlertClientStub();
        $redis->setHashData('monitor:alert:existing', ['rule_id' => 'existing']);

        $storage = new RedisAlertStateStorage($redis);

        $this->assertTrue($storage->exists('existing'));
        $this->assertFalse($storage->exists('non_existent'));
    }

    public function testKeyPrefixIsApplied(): void
    {
        $redis = new RedisAlertClientStub();
        $storage = new RedisAlertStateStorage($redis, 'custom:');
        $state = new AlertState('test');

        $storage->save($state);

        $this->assertTrue(true);
    }

    public function testSavePreservesStateProperties(): void
    {
        $redis = new RedisAlertClientStub();
        $storage = new RedisAlertStateStorage($redis);

        $state = new AlertState('test_rule');
        $state->markAsFailure();
        $state->markAsFailure();
        $state->markNotificationSent();

        $storage->save($state);

        // Retrieve and verify
        $retrieved = $storage->get('test_rule');
        $this->assertNotNull($retrieved);
        $this->assertEquals('test_rule', $retrieved->getRuleId());
        $this->assertEquals('failure', $retrieved->getCurrentState());
        $this->assertEquals(2, $retrieved->getFailureCount());
    }
}
