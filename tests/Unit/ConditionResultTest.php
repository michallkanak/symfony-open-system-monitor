<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\Core\ConditionEvaluator\ConditionResult;

class ConditionResultTest extends TestCase
{
    public function testCreateConditionResult(): void
    {
        $result = new ConditionResult(
            passes: true,
            actualValue: 100,
            expectedValue: 50,
            message: 'Test passed'
        );

        $this->assertTrue($result->passes());
        $this->assertEquals(100, $result->getActualValue());
        $this->assertEquals(50, $result->getExpectedValue());
        $this->assertEquals('Test passed', $result->getMessage());
    }

    public function testFailingCondition(): void
    {
        $result = new ConditionResult(
            passes: false,
            actualValue: 25,
            expectedValue: 50,
            message: 'Below threshold'
        );

        $this->assertFalse($result->passes());
    }

    public function testWithArrayValues(): void
    {
        $result = new ConditionResult(
            passes: true,
            actualValue: ['a', 'b', 'c'],
            expectedValue: 3,
            message: 'Count matches'
        );

        $this->assertIsArray($result->getActualValue());
        $this->assertCount(3, $result->getActualValue());
    }
}
