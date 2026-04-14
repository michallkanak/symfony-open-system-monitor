<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\RateLimit;

use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\RateLimit\NotificationRateLimiter;

class NotificationRateLimiterTest extends TestCase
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

    public function testDefaultLimits(): void
    {
        $limiter = new NotificationRateLimiter([], $this->cacheDir);

        // Email default: 500
        for ($i = 0; $i < 500; ++$i) {
            $this->assertTrue($limiter->canSend('email', 'test_rule'));
            $limiter->recordSend('email', 'test_rule');
        }

        // 501st should fail
        $this->assertFalse($limiter->canSend('email', 'test_rule'));

        // SMS default: 50
        for ($i = 0; $i < 50; ++$i) {
            $this->assertTrue($limiter->canSend('sms', 'test_rule'));
            $limiter->recordSend('sms', 'test_rule');
        }

        // 51st should fail
        $this->assertFalse($limiter->canSend('sms', 'test_rule'));
    }

    public function testCustomLimits(): void
    {
        $limiter = new NotificationRateLimiter([
            'email' => 10,
            'sms' => 5,
        ], $this->cacheDir);

        // Test email limit of 10
        for ($i = 0; $i < 10; ++$i) {
            $this->assertTrue($limiter->canSend('email', 'rule1'));
            $limiter->recordSend('email', 'rule1');
        }

        $this->assertFalse($limiter->canSend('email', 'rule1'));

        // Test SMS limit of 5
        for ($i = 0; $i < 5; ++$i) {
            $this->assertTrue($limiter->canSend('sms', 'rule2'));
            $limiter->recordSend('sms', 'rule2');
        }

        $this->assertFalse($limiter->canSend('sms', 'rule2'));
    }

    public function testPerRuleTracking(): void
    {
        $limiter = new NotificationRateLimiter(['email' => 10], $this->cacheDir);

        // Fill limit for rule1
        for ($i = 0; $i < 10; ++$i) {
            $limiter->recordSend('email', 'rule1');
        }

        // rule1 should be limited
        $this->assertFalse($limiter->canSend('email', 'rule1'));

        // rule2 should still be available
        $this->assertTrue($limiter->canSend('email', 'rule2'));
    }

    public function testGetRemainingQuota(): void
    {
        $limiter = new NotificationRateLimiter(['email' => 10], $this->cacheDir);

        $this->assertEquals(10, $limiter->getRemainingQuota('email', 'test_rule'));

        $limiter->recordSend('email', 'test_rule');
        $this->assertEquals(9, $limiter->getRemainingQuota('email', 'test_rule'));

        for ($i = 0; $i < 9; ++$i) {
            $limiter->recordSend('email', 'test_rule');
        }

        $this->assertEquals(0, $limiter->getRemainingQuota('email', 'test_rule'));
    }

    public function testGetCurrentCount(): void
    {
        $limiter = new NotificationRateLimiter([], $this->cacheDir);

        $this->assertEquals(0, $limiter->getCurrentCount('slack', 'api_check'));

        $limiter->recordSend('slack', 'api_check');
        $this->assertEquals(1, $limiter->getCurrentCount('slack', 'api_check'));

        $limiter->recordSend('slack', 'api_check');
        $this->assertEquals(2, $limiter->getCurrentCount('slack', 'api_check'));
    }

    public function testReset(): void
    {
        $limiter = new NotificationRateLimiter(['email' => 5], $this->cacheDir);

        // Fill the limit
        for ($i = 0; $i < 5; ++$i) {
            $limiter->recordSend('email', 'rule1');
        }

        $this->assertFalse($limiter->canSend('email', 'rule1'));

        // Reset
        $limiter->reset('email', 'rule1');

        // Should be available again
        $this->assertTrue($limiter->canSend('email', 'rule1'));
        $this->assertEquals(5, $limiter->getRemainingQuota('email', 'rule1'));
    }

    public function testResetAll(): void
    {
        $limiter = new NotificationRateLimiter(['email' => 5], $this->cacheDir);

        $limiter->recordSend('email', 'rule1');
        $limiter->recordSend('email', 'rule2');
        $limiter->recordSend('slack', 'rule3');

        $this->assertEquals(1, $limiter->getCurrentCount('email', 'rule1'));
        $this->assertEquals(1, $limiter->getCurrentCount('email', 'rule2'));
        $this->assertEquals(1, $limiter->getCurrentCount('slack', 'rule3'));

        $limiter->resetAll();

        $this->assertEquals(0, $limiter->getCurrentCount('email', 'rule1'));
        $this->assertEquals(0, $limiter->getCurrentCount('email', 'rule2'));
        $this->assertEquals(0, $limiter->getCurrentCount('slack', 'rule3'));
    }

    public function testPersistence(): void
    {
        $cacheDir = $this->cacheDir;

        // Create limiter and record sends
        $limiter1 = new NotificationRateLimiter(['email' => 10], $cacheDir);
        $limiter1->recordSend('email', 'rule1');
        $limiter1->recordSend('email', 'rule1');
        $limiter1->recordSend('email', 'rule1');

        // Create new instance - should load persisted data
        $limiter2 = new NotificationRateLimiter(['email' => 10], $cacheDir);
        $this->assertEquals(3, $limiter2->getCurrentCount('email', 'rule1'));
        $this->assertEquals(7, $limiter2->getRemainingQuota('email', 'rule1'));
    }

    public function testMultipleChannelsSeparately(): void
    {
        $limiter = new NotificationRateLimiter([
            'email' => 10,
            'sms' => 5,
            'slack' => 20,
        ], $this->cacheDir);

        // Use different amounts per channel
        $limiter->recordSend('email', 'rule1');
        $limiter->recordSend('email', 'rule1');
        $limiter->recordSend('sms', 'rule1');
        $limiter->recordSend('slack', 'rule1');

        $this->assertEquals(8, $limiter->getRemainingQuota('email', 'rule1'));
        $this->assertEquals(4, $limiter->getRemainingQuota('sms', 'rule1'));
        $this->assertEquals(19, $limiter->getRemainingQuota('slack', 'rule1'));
    }
}
