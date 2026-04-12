<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\Core\Notification\Notification;

class NotificationTest extends TestCase
{
    public function testCreateNotification(): void
    {
        $notification = new Notification(
            title: 'Test Title',
            message: 'Test Message',
            ruleName: 'Test Rule',
            status: 'failure',
            metadata: ['key' => 'value']
        );

        $this->assertEquals('Test Title', $notification->getTitle());
        $this->assertEquals('Test Message', $notification->getMessage());
        $this->assertEquals('Test Rule', $notification->getRuleName());
        $this->assertEquals('failure', $notification->getStatus());
        $this->assertEquals(['key' => 'value'], $notification->getMetadata());
    }

    public function testIsSuccess(): void
    {
        $successNotification = new Notification(
            title: 'Success',
            message: 'All good',
            ruleName: 'Test',
            status: 'success'
        );

        $failureNotification = new Notification(
            title: 'Failure',
            message: 'Error',
            ruleName: 'Test',
            status: 'failure'
        );

        $this->assertTrue($successNotification->isSuccess());
        $this->assertFalse($failureNotification->isSuccess());
    }

    public function testIsFailure(): void
    {
        $successNotification = new Notification('S', 'M', 'R', 'success');
        $failureNotification = new Notification('F', 'M', 'R', 'failure');

        $this->assertFalse($successNotification->isFailure());
        $this->assertTrue($failureNotification->isFailure());
    }
}
