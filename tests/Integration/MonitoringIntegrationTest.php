<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mailer\MailerInterface;
use SymfonyOpenSystemMonitor\Core\RuleEngine\RuleEngine;
use SymfonyOpenSystemMonitor\Core\Scheduler\CronScheduler;
use SymfonyOpenSystemMonitor\MonitorType\UrlMonitorType;
use SymfonyOpenSystemMonitor\NotificationChannel\EmailChannel;
use SymfonyOpenSystemMonitor\Storage\FilesystemAlertStateStorage;
use SymfonyOpenSystemMonitor\Storage\FilesystemLogStorage;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

class MonitoringIntegrationTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir().'/monitor_test_'.uniqid();
        mkdir($this->tempDir.'/logs', 0777, true);
        mkdir($this->tempDir.'/alerts', 0777, true);
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->tempDir);
    }

    public function testFullMonitoringCycle(): void
    {
        // Create mocks
        $mockResponse = new MockResponse('OK', ['http_code' => 200]);
        $httpClient = new MockHttpClient($mockResponse);
        $mailer = $this->createStub(MailerInterface::class);

        // Create components
        $urlMonitor = new UrlMonitorType($httpClient);
        $emailChannel = new EmailChannel(new Environment(new ArrayLoader()), $mailer);
        $logStorage = new FilesystemLogStorage($this->tempDir.'/logs');
        $alertStateStorage = new FilesystemAlertStateStorage($this->tempDir.'/alerts');

        // Define rule
        $rules = [[
            'name' => 'Test Website',
            'type' => 'url',
            'config' => [
                'url' => 'https://example.com',
                'expected_status' => 200,
            ],
            'schedule' => [
                'cron' => '* * * * *',
                'notify_on_recovery' => false,
            ],
            'notifications' => [],
        ]];

        // Create engine
        $engine = new RuleEngine(
            rules: $rules,
            scheduler: new CronScheduler(),
            logStorage: $logStorage,
            alertStateStorage: $alertStateStorage,
            logger: null,
            monitorTypes: [$urlMonitor],
            notificationChannels: [$emailChannel]
        );

        // Execute
        $results = $engine->executeAllDueRules();

        // Verify
        $this->assertCount(1, $results);
        $this->assertTrue($results['Test Website']->isSuccess());

        // Check that log was saved
        $logs = $logStorage->findRecent(10);
        $this->assertCount(1, $logs);
    }

    private function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir.'/'.$file;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
