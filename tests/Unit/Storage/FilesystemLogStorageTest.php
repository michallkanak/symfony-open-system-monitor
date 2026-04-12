<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\Storage;

use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\Entity\MonitorLog;
use SymfonyOpenSystemMonitor\Storage\FilesystemLogStorage;

class FilesystemLogStorageTest extends TestCase
{
    private string $tmpDir;
    private FilesystemLogStorage $storage;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir().'/monitor_test_'.uniqid();
        mkdir($this->tmpDir, 0777, true);
        $this->storage = new FilesystemLogStorage($this->tmpDir);
    }

    protected function tearDown(): void
    {
        // Clean up temp directory
        if (is_dir($this->tmpDir)) {
            $files = glob($this->tmpDir.'/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($this->tmpDir);
        }
    }

    public function testSaveLog(): void
    {
        $log = new MonitorLog(
            ruleId: 'test-rule',
            success: true,
            message: 'Test message',
            responseTime: 123.45,
            metadata: ['key' => 'value']
        );

        $this->storage->save($log);

        // Check that file was created
        $files = glob($this->tmpDir.'/log_test-rule_*.json');
        $this->assertCount(1, $files);

        // Verify content
        $content = file_get_contents($files[0]);
        $data = json_decode($content, true);
        $this->assertEquals('test-rule', $data['rule_id']);
        $this->assertTrue($data['success']);
    }

    public function testFindByRule(): void
    {
        // Save multiple logs
        for ($i = 0; $i < 5; ++$i) {
            $log = new MonitorLog(
                ruleId: 'test-rule',
                success: 0 === $i % 2,
                message: "Message {$i}"
            );
            $this->storage->save($log);
            sleep(1); // 1 second delay to ensure different file timestamps
        }

        $logs = $this->storage->findByRule('test-rule', 3);

        $this->assertCount(3, $logs);
        $this->assertInstanceOf(MonitorLog::class, $logs[0]);
    }

    public function testCleanup(): void
    {
        // Create old log file
        $oldFilename = $this->tmpDir.'/log_old-rule_2020-01-01_00-00-00.json';
        file_put_contents($oldFilename, json_encode([
            'rule_id' => 'old-rule',
            'timestamp' => '2020-01-01T00:00:00+00:00',
            'success' => true,
            'message' => 'Old message',
            'response_time' => null,
            'metadata' => [],
        ]));

        // Set file modification time to 35 days ago
        touch($oldFilename, time() - (35 * 86400));

        // Create recent log
        $log = new MonitorLog('recent-rule', true, 'Recent');
        $this->storage->save($log);

        // Cleanup logs older than 30 days
        $deleted = $this->storage->cleanup(30);

        $this->assertEquals(1, $deleted);

        // Verify old file is gone
        $this->assertFileDoesNotExist($oldFilename);
    }

    public function testFindRecent(): void
    {
        // Create several logs for different rules
        for ($i = 0; $i < 3; ++$i) {
            $log = new MonitorLog(
                ruleId: "rule-{$i}",
                success: true,
                message: "Message {$i}"
            );
            $this->storage->save($log);
            usleep(100000);
        }

        $logs = $this->storage->findRecent(2);

        $this->assertCount(2, $logs);
        $this->assertInstanceOf(MonitorLog::class, $logs[0]);
    }
}
