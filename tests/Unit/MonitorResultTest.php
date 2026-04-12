<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\Core\Monitor\MonitorResult;

class MonitorResultTest extends TestCase
{
    public function testCreateSuccessfulResult(): void
    {
        $result = new MonitorResult(
            success: true,
            message: 'Test passed',
            responseTime: 123.45,
            metadata: ['key' => 'value']
        );

        $this->assertTrue($result->isSuccess());
        $this->assertEquals('Test passed', $result->getMessage());
        $this->assertEquals(123.45, $result->getResponseTime());
        $this->assertEquals(['key' => 'value'], $result->getMetadata());
    }

    public function testCreateFailureResult(): void
    {
        $result = new MonitorResult(
            success: false,
            message: 'Test failed'
        );

        $this->assertFalse($result->isSuccess());
        $this->assertEquals('Test failed', $result->getMessage());
        $this->assertNull($result->getResponseTime());
    }

    public function testAddMetadata(): void
    {
        $result = new MonitorResult(
            success: true,
            message: 'Test'
        );

        $result->addMetadata('newKey', 'newValue');

        $this->assertEquals(['newKey' => 'newValue'], $result->getMetadata());
    }
}
