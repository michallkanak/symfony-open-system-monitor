<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\Core\Scheduler\CronScheduler;

class CronSchedulerTest extends TestCase
{
    private CronScheduler $scheduler;

    protected function setUp(): void
    {
        $this->scheduler = new CronScheduler();
    }

    public function testShouldRunEveryMinute(): void
    {
        $result = $this->scheduler->shouldRun('* * * * *', new \DateTime('2024-01-01 12:00:00'));
        $this->assertTrue($result);
    }

    public function testShouldRunEveryFiveMinutes(): void
    {
        $shouldRun = $this->scheduler->shouldRun('*/5 * * * *', new \DateTime('2024-01-01 12:05:00'));
        $this->assertTrue($shouldRun);

        $shouldNotRun = $this->scheduler->shouldRun('*/5 * * * *', new \DateTime('2024-01-01 12:03:00'));
        $this->assertFalse($shouldNotRun);
    }

    public function testIsValidExpression(): void
    {
        $this->assertTrue($this->scheduler->isValidExpression('* * * * *'));
        $this->assertTrue($this->scheduler->isValidExpression('0 0 * * *'));
        $this->assertTrue($this->scheduler->isValidExpression('*/5 * * * *'));
        $this->assertFalse($this->scheduler->isValidExpression('invalid'));
    }

    public function testGetNextRunTime(): void
    {
        $nextRun = $this->scheduler->getNextRunTime('0 0 * * *');
        $this->assertInstanceOf(\DateTimeInterface::class, $nextRun);
    }
}
