<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\Storage;

use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\Entity\AlertState;
use SymfonyOpenSystemMonitor\Storage\FilesystemAlertStateStorage;

class FilesystemAlertStateStorageTest extends TestCase
{
    private string $tmpDir;
    private FilesystemAlertStateStorage $storage;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir().'/monitor_alerts_'.uniqid();
        mkdir($this->tmpDir, 0777, true);
        $this->storage = new FilesystemAlertStateStorage($this->tmpDir);
    }

    protected function tearDown(): void
    {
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

    public function testSaveAndGet(): void
    {
        $state = new AlertState('test_rule');
        $state->markAsFailure();

        $this->storage->save($state);

        $retrieved = $this->storage->get('test_rule');

        $this->assertNotNull($retrieved);
        $this->assertEquals('test_rule', $retrieved->getRuleId());
        $this->assertEquals('failure', $retrieved->getCurrentState());
    }

    public function testGetNonExistentReturnsNull(): void
    {
        $result = $this->storage->get('non_existent_rule');

        $this->assertNull($result);
    }

    public function testSaveUpdatesExistingState(): void
    {
        $state = new AlertState('update_test');
        $state->markAsFailure();
        $this->storage->save($state);

        // Update the state
        $state->markAsFailure(); // Second failure
        $this->storage->save($state);

        $retrieved = $this->storage->get('update_test');
        $this->assertEquals(2, $retrieved->getFailureCount());
    }

    public function testDelete(): void
    {
        $state = new AlertState('delete_me');
        $this->storage->save($state);

        $this->assertNotNull($this->storage->get('delete_me'));

        $this->storage->delete('delete_me');

        $this->assertNull($this->storage->get('delete_me'));
    }

    public function testExists(): void
    {
        $state = new AlertState('exists_test');
        $this->storage->save($state);

        $this->assertTrue($this->storage->exists('exists_test'));
        $this->assertFalse($this->storage->exists('non_existent'));
    }

    public function testStatePreservesAllProperties(): void
    {
        $state = new AlertState('comprehensive_test');
        $state->markAsFailure();
        $state->markAsFailure();
        $state->markNotificationSent();

        $this->storage->save($state);
        $retrieved = $this->storage->get('comprehensive_test');

        $this->assertEquals(2, $retrieved->getFailureCount());
        $this->assertEquals('failure', $retrieved->getCurrentState());
        $this->assertNotNull($retrieved->getFirstFailureAt());
        $this->assertNotNull($retrieved->getLastNotificationAt());
    }
}
