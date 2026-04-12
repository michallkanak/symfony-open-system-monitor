<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\Entity\AlertState;

class AlertStateTest extends TestCase
{
    public function testCreateNewAlertState(): void
    {
        $state = new AlertState('test-rule-id');

        $this->assertEquals('test-rule-id', $state->getRuleId());
        $this->assertEquals('ok', $state->getCurrentState());
        $this->assertTrue($state->isOk());
        $this->assertFalse($state->isFailure());
        $this->assertEquals(0, $state->getFailureCount());
        $this->assertNull($state->getFirstFailureAt());
    }

    public function testMarkAsFailure(): void
    {
        $state = new AlertState('test-rule-id');

        $state->markAsFailure();

        $this->assertTrue($state->isFailure());
        $this->assertEquals(1, $state->getFailureCount());
        $this->assertNotNull($state->getFirstFailureAt());
        $this->assertNotNull($state->getLastCheckAt());
    }

    public function testMultipleFailures(): void
    {
        $state = new AlertState('test-rule-id');

        $state->markAsFailure();
        $firstFailureTime = $state->getFirstFailureAt();

        sleep(1);
        $state->markAsFailure();

        $this->assertEquals(2, $state->getFailureCount());
        $this->assertEquals($firstFailureTime, $state->getFirstFailureAt());
    }

    public function testMarkAsRecovered(): void
    {
        $state = new AlertState('test-rule-id');

        $state->markAsFailure();
        $state->markAsRecovered();

        $this->assertTrue($state->isOk());
        $this->assertEquals(0, $state->getFailureCount());
        $this->assertNull($state->getFirstFailureAt());
    }

    public function testShouldRemind(): void
    {
        $state = new AlertState('test-rule-id');

        // No notification sent yet
        $this->assertTrue($state->shouldRemind(60));

        $state->markNotificationSent();

        // Just sent, should not remind
        $this->assertFalse($state->shouldRemind(60));

        // Should remind after interval passed (tested with 0 interval)
        $this->assertTrue($state->shouldRemind(0));
    }
}
