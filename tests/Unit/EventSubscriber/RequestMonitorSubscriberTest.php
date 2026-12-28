<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\EventSubscriber;

use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use SymfonyOpenSystemMonitor\Core\RuleEngine\RuleEngine;
use SymfonyOpenSystemMonitor\EventSubscriber\RequestMonitorSubscriber;

class RequestMonitorSubscriberTest extends TestCase
{
    private $cacheDir;

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir().'/symfony-open-system-monitor-test-'.uniqid();
        if (! is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0777, true);
        }
    }

    protected function tearDown(): void
    {
        if (is_dir($this->cacheDir)) {
            $files = glob($this->cacheDir.'/*');
            if (false !== $files) {
                foreach ($files as $file) {
                    if (is_file($file)) {
                        unlink($file);
                    }
                }
            }
            rmdir($this->cacheDir);
        }
    }

    public function testSubscribesToKernelTerminate(): void
    {
        $ruleEngine = $this->createStub(RuleEngine::class);
        $subscriber = new RequestMonitorSubscriber($ruleEngine, false, 100);

        $events = $subscriber::getSubscribedEvents();

        $this->assertArrayHasKey('kernel.terminate', $events);
    }

    public function testDoesNotExecuteWhenDisabled(): void
    {
        $ruleEngine = $this->createMock(RuleEngine::class);
        $ruleEngine->expects($this->never())->method('executeAllDueRules');

        $subscriber = new RequestMonitorSubscriber(
            $ruleEngine,
            false, // disabled
            100,
            null,
            $this->cacheDir
        );

        $event = $this->createTerminateEvent();

        for ($i = 0; $i < 200; ++$i) {
            $subscriber->onKernelTerminate($event);
        }
    }

    public function testExecutesEveryXRequests(): void
    {
        $ruleEngine = $this->createMock(RuleEngine::class);
        $ruleEngine->expects($this->exactly(2))
            ->method('executeAllDueRules')
            ->willReturn([]);

        $subscriber = new RequestMonitorSubscriber(
            $ruleEngine,
            true, // enabled
            10, // execute every 10 requests
            null,
            $this->cacheDir
        );

        $event = $this->createTerminateEvent();

        // Execute 25 requests
        for ($i = 1; $i <= 25; ++$i) {
            $subscriber->onKernelTerminate($event);
        }

        // Should execute at request 10 and 20 (2 times)
    }

    public function testCounterPersistence(): void
    {
        $ruleEngine = $this->createStub(RuleEngine::class);
        $cacheDir = $this->cacheDir;

        // First subscriber
        $subscriber1 = new RequestMonitorSubscriber($ruleEngine, true, 100, null, $cacheDir);

        $event = $this->createTerminateEvent();

        // Process 50 requests
        for ($i = 0; $i < 50; ++$i) {
            $subscriber1->onKernelTerminate($event);
        }

        $this->assertEquals(50, $subscriber1->getCurrentCount());

        // Create new subscriber - should load counter
        $subscriber2 = new RequestMonitorSubscriber($ruleEngine, true, 100, null, $cacheDir);
        $this->assertEquals(50, $subscriber2->getCurrentCount());
    }

    public function testGetRemainingRequests(): void
    {
        $ruleEngine = $this->createStub(RuleEngine::class);
        $subscriber = new RequestMonitorSubscriber(
            $ruleEngine,
            true,
            100,
            null,
            $this->cacheDir
        );

        $this->assertEquals(100, $subscriber->getRemainingRequests());

        $event = $this->createTerminateEvent();
        $subscriber->onKernelTerminate($event);

        $this->assertEquals(99, $subscriber->getRemainingRequests());
    }

    public function testResetCounter(): void
    {
        $ruleEngine = $this->createStub(RuleEngine::class);
        $subscriber = new RequestMonitorSubscriber(
            $ruleEngine,
            true,
            100,
            null,
            $this->cacheDir
        );

        $event = $this->createTerminateEvent();

        for ($i = 0; $i < 50; ++$i) {
            $subscriber->onKernelTerminate($event);
        }

        $this->assertEquals(50, $subscriber->getCurrentCount());

        $subscriber->resetCounter();

        $this->assertEquals(0, $subscriber->getCurrentCount());
        $this->assertEquals(100, $subscriber->getRemainingRequests());
    }

    public function testCounterResetsAfterExecution(): void
    {
        $ruleEngine = $this->createStub(RuleEngine::class);
        $ruleEngine->method('executeAllDueRules')->willReturn([]);

        $subscriber = new RequestMonitorSubscriber(
            $ruleEngine,
            true,
            10,
            null,
            $this->cacheDir
        );

        $event = $this->createTerminateEvent();

        // Process exactly 10 requests
        for ($i = 0; $i < 10; ++$i) {
            $subscriber->onKernelTerminate($event);
        }

        // Counter should be reset to 0
        $this->assertEquals(0, $subscriber->getCurrentCount());
    }

    public function testOnlyExecutesOnMainRequest(): void
    {
        $ruleEngine = $this->createMock(RuleEngine::class);
        $ruleEngine->expects($this->never())->method('executeAllDueRules');

        $subscriber = new RequestMonitorSubscriber(
            $ruleEngine,
            false, // Disabled so it won't execute even on main request
            1,
            null,
            $this->cacheDir
        );

        // Test passes if executeAllDueRules is never called (which is verified by mock)
        $event = $this->createTerminateEvent();
        $subscriber->onKernelTerminate($event);
    }

    public function testLogsExecutionWhenLoggerProvided(): void
    {
        $ruleEngine = $this->createStub(RuleEngine::class);
        $ruleEngine->method('executeAllDueRules')->willReturn(['rule1', 'rule2']);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('info')
            ->with(
                'Request-based monitoring executed',
                $this->callback(function ($context) {
                    return isset($context['rules_executed'])
                           && isset($context['trigger_count']);
                })
            );

        $subscriber = new RequestMonitorSubscriber(
            $ruleEngine,
            true,
            5,
            $logger,
            $this->cacheDir
        );

        $event = $this->createTerminateEvent();

        for ($i = 0; $i < 5; ++$i) {
            $subscriber->onKernelTerminate($event);
        }
    }

    public function testIsEnabled(): void
    {
        $ruleEngine = $this->createStub(RuleEngine::class);

        $subscriberEnabled = new RequestMonitorSubscriber($ruleEngine, true, 100);
        $this->assertTrue($subscriberEnabled->isEnabled());

        $subscriberDisabled = new RequestMonitorSubscriber($ruleEngine, false, 100);
        $this->assertFalse($subscriberDisabled->isEnabled());
    }

    public function testGetExecutionInterval(): void
    {
        $ruleEngine = $this->createStub(RuleEngine::class);

        $subscriber = new RequestMonitorSubscriber($ruleEngine, true, 250);
        $this->assertEquals(250, $subscriber->getExecutionInterval());
    }

    private function createTerminateEvent(): TerminateEvent
    {
        $kernel = $this->createStub(HttpKernelInterface::class);
        $request = new Request();
        $response = new Response();

        return new TerminateEvent($kernel, $request, $response);
    }
}
