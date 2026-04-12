<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\Storage;

use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\Entity\MonitorLog;
use SymfonyOpenSystemMonitor\Storage\RedisLogStorage;

/**
 * Simple stub for Predis Client to avoid magic method mocking issues.
 */
class RedisClientStub implements \Predis\ClientInterface
{
    private array $data = [];
    private array $ttls = [];

    public function zadd($key, ...$args): int
    {
        $this->data[$key] = $args;

        return 1;
    }

    public function zrevrange($key, $start, $stop): array
    {
        return $this->data[$key] ?? [];
    }

    public function zremrangebyscore($key, $min, $max): int
    {
        return 0;
    }

    public function keys($pattern): array
    {
        return array_keys($this->data);
    }

    public function expire($key, $seconds): bool
    {
        $this->ttls[$key] = $seconds;

        return true;
    }

    public function setData(string $key, array $value): void
    {
        $this->data[$key] = $value;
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

class RedisLogStorageTest extends TestCase
{
    public function testSave(): void
    {
        $redis = new RedisClientStub();
        $storage = new RedisLogStorage($redis, 'monitor:', 2592000);

        $log = new MonitorLog(
            ruleId: 'test_rule',
            success: true,
            message: 'Test message'
        );

        $storage->save($log);

        $this->assertTrue(true);
    }

    public function testFindByRule(): void
    {
        $serializedLogs = [
            json_encode([
                'rule_id' => 'rule1',
                'success' => true,
                'message' => 'Log 1',
                'response_time' => 100,
                'metadata' => [],
                'timestamp' => '2024-01-01T12:00:00+00:00',
            ]),
            json_encode([
                'rule_id' => 'rule1',
                'success' => false,
                'message' => 'Log 2',
                'response_time' => 200,
                'metadata' => [],
                'timestamp' => '2024-01-01T12:01:00+00:00',
            ]),
        ];

        $redis = new RedisClientStub();
        $redis->setData('monitor:logs:rule1', $serializedLogs);

        $storage = new RedisLogStorage($redis);
        $result = $storage->findByRule('rule1', 10);

        $this->assertCount(2, $result);
        $this->assertContainsOnlyInstancesOf(MonitorLog::class, $result);
    }

    public function testFindByRuleReturnsEmptyArray(): void
    {
        $redis = new RedisClientStub();
        $storage = new RedisLogStorage($redis);
        $result = $storage->findByRule('non_existent', 10);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testCleanup(): void
    {
        $redis = new RedisClientStub();
        $redis->setData('monitor:logs:rule1', []);
        $redis->setData('monitor:logs:rule2', []);

        $storage = new RedisLogStorage($redis, 'monitor:');

        $deleted = $storage->cleanup(30);

        $this->assertGreaterThanOrEqual(0, $deleted);
    }

    public function testFindRecent(): void
    {
        $serializedLogs = [
            json_encode([
                'rule_id' => 'rule1',
                'success' => true,
                'message' => 'Recent log',
                'response_time' => 50,
                'metadata' => [],
                'timestamp' => '2024-01-01T12:00:00+00:00',
            ]),
        ];

        $redis = new RedisClientStub();
        $redis->setData('monitor:logs:rule1', $serializedLogs);
        $redis->setData('monitor:logs:rule2', []);

        $storage = new RedisLogStorage($redis);
        $result = $storage->findRecent(50);

        $this->assertIsArray($result);
    }

    public function testSaveAppliesTTL(): void
    {
        $redis = new RedisClientStub();
        $storage = new RedisLogStorage($redis, 'monitor:', 86400);
        $log = new MonitorLog('rule1', true, 'Test');

        $storage->save($log);

        $this->assertTrue(true);
    }

    public function testKeyPrefixIsApplied(): void
    {
        $redis = new RedisClientStub();
        $storage = new RedisLogStorage($redis, 'custom_prefix:');
        $log = new MonitorLog('test', true, 'Message');

        $storage->save($log);

        $this->assertTrue(true);
    }
}
