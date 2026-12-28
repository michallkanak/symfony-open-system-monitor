<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\Core\Monitor\MonitorResult;
use SymfonyOpenSystemMonitor\Core\RuleEngine\RuleEngine;
use SymfonyOpenSystemMonitor\Core\Scheduler\CronScheduler;
use SymfonyOpenSystemMonitor\Entity\AlertState;
use SymfonyOpenSystemMonitor\MonitorType\MonitorTypeInterface;
use SymfonyOpenSystemMonitor\NotificationChannel\NotificationChannelInterface;
use SymfonyOpenSystemMonitor\Storage\AlertStateStorageInterface;
use SymfonyOpenSystemMonitor\Storage\LogStorageInterface;

class RuleEngineTest extends TestCase
{
    public function testLoadRules(): void
    {
        $rules = [
            ['name' => 'Test Rule 1', 'type' => 'url', 'config' => []],
            ['name' => 'Test Rule 2', 'type' => 'url', 'config' => []],
        ];

        $engine = $this->createRuleEngine($rules);
        $loaded = $engine->loadRules();

        $this->assertCount(2, $loaded);
        $this->assertEquals('Test Rule 1', $loaded[0]['name']);
    }

    public function testExecuteRule(): void
    {
        $rules = [[
            'name' => 'Test Rule',
            'type' => 'test',
            'config' => ['test' => true],
        ]];

        $monitorType = $this->createStub(MonitorTypeInterface::class);
        $monitorType->method('getName')->willReturn('test');
        $monitorType->method('execute')
            ->willReturn(new MonitorResult(true, 'Success'));

        $engine = $this->createRuleEngine($rules, [$monitorType]);
        $result = $engine->executeRule($rules[0]);

        $this->assertTrue($result->isSuccess());
    }

    public function testProcessResultSavesLog(): void
    {
        $rule = [
            'name' => 'Test Rule',
            'type' => 'test',
            'schedule' => ['cron' => '* * * * *'],
            'notifications' => [],
        ];

        $logStorage = $this->createMock(LogStorageInterface::class);
        $logStorage->expects($this->once())->method('save');

        $alertStateStorage = $this->createMock(AlertStateStorageInterface::class);
        $alertStateStorage->method('get')->willReturn(null);
        $alertStateStorage->expects($this->atLeastOnce())->method('save');

        $engine = new RuleEngine(
            rules: [$rule],
            scheduler: new CronScheduler(),
            logStorage: $logStorage,
            alertStateStorage: $alertStateStorage
        );

        $result = new MonitorResult(true, 'Success');
        $engine->processResult($rule, $result);
    }

    public function testProcessResultSendsNotificationOnFailure(): void
    {
        $rule = [
            'name' => 'Test Rule',
            'type' => 'test',
            'schedule' => ['cron' => '* * * * *'],
            'notifications' => [
                ['channel' => 'test', 'config' => []],
            ],
        ];

        $channel = $this->createMock(NotificationChannelInterface::class);
        $channel->method('getName')->willReturn('test');
        $channel->expects($this->once())->method('send');

        $logStorage = $this->createStub(LogStorageInterface::class);
        $logStorage->method('save');

        $alertStateStorage = $this->createStub(AlertStateStorageInterface::class);
        $alertStateStorage->method('get')->willReturn(new AlertState('test-rule'));
        $alertStateStorage->method('save');

        $engine = new RuleEngine(
            rules: [$rule],
            scheduler: new CronScheduler(),
            logStorage: $logStorage,
            alertStateStorage: $alertStateStorage,
            logger: null,
            monitorTypes: [],
            notificationChannels: [$channel]
        );

        $result = new MonitorResult(false, 'Failure');
        $engine->processResult($rule, $result);
    }

    private function createRuleEngine(array $rules, array $monitorTypes = []): RuleEngine
    {
        return new RuleEngine(
            rules: $rules,
            scheduler: new CronScheduler(),
            logStorage: $this->createStub(LogStorageInterface::class),
            alertStateStorage: $this->createStub(AlertStateStorageInterface::class),
            logger: null,
            monitorTypes: $monitorTypes,
            notificationChannels: []
        );
    }
}
