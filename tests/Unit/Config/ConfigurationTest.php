<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\Config;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use SymfonyOpenSystemMonitor\Config\Configuration;

class ConfigurationTest extends TestCase
{
    private Processor $processor;
    private Configuration $configuration;

    protected function setUp(): void
    {
        $this->processor = new Processor();
        $this->configuration = new Configuration();
    }

    public function testNotificationProfilesAreOptional(): void
    {
        $config = $this->processor->processConfiguration(
            $this->configuration,
            [['rules' => []]]
        );

        $this->assertArrayHasKey('notification_profiles', $config);
        $this->assertSame([], $config['notification_profiles']);
    }

    public function testNotificationProfilesParsedCorrectly(): void
    {
        $config = $this->processor->processConfiguration(
            $this->configuration,
            [[
                'notification_profiles' => [
                    'admin_email' => [
                        'channel' => 'email',
                        'config' => ['to' => 'admin@example.com'],
                    ],
                    'oncall_sms' => [
                        'channel' => 'sms',
                        'config' => ['to' => '+48123456789', 'token' => 'secret'],
                    ],
                ],
                'rules' => [],
            ]]
        );

        $this->assertArrayHasKey('admin_email', $config['notification_profiles']);
        $this->assertSame('email', $config['notification_profiles']['admin_email']['channel']);
        $this->assertSame('admin@example.com', $config['notification_profiles']['admin_email']['config']['to']);

        $this->assertArrayHasKey('oncall_sms', $config['notification_profiles']);
        $this->assertSame('sms', $config['notification_profiles']['oncall_sms']['channel']);
    }

    public function testNotificationProfileDefaultConfigIsEmptyArray(): void
    {
        $config = $this->processor->processConfiguration(
            $this->configuration,
            [[
                'notification_profiles' => [
                    'simple' => ['channel' => 'email'],
                ],
                'rules' => [],
            ]]
        );

        $this->assertSame([], $config['notification_profiles']['simple']['config']);
    }

    public function testInlineChannelNotificationIsValid(): void
    {
        $config = $this->processor->processConfiguration(
            $this->configuration,
            [[
                'rules' => [[
                    'name' => 'Test',
                    'type' => 'url',
                    'config' => ['url' => 'https://example.com'],
                    'schedule' => ['cron' => '* * * * *'],
                    'notifications' => [
                        ['channel' => 'email', 'config' => ['to' => 'a@b.com']],
                    ],
                ]],
            ]]
        );

        $this->assertSame('email', $config['rules'][0]['notifications'][0]['channel']);
        $this->assertNull($config['rules'][0]['notifications'][0]['use']);
    }

    public function testUseReferenceNotificationIsValid(): void
    {
        $config = $this->processor->processConfiguration(
            $this->configuration,
            [[
                'rules' => [[
                    'name' => 'Test',
                    'type' => 'url',
                    'config' => ['url' => 'https://example.com'],
                    'schedule' => ['cron' => '* * * * *'],
                    'notifications' => [
                        ['use' => 'admin_email'],
                    ],
                ]],
            ]]
        );

        $this->assertSame('admin_email', $config['rules'][0]['notifications'][0]['use']);
        $this->assertNull($config['rules'][0]['notifications'][0]['channel']);
    }

    public function testBothChannelAndUseThrowsException(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageMatches('/cannot have both/');

        $this->processor->processConfiguration(
            $this->configuration,
            [[
                'rules' => [[
                    'name' => 'Test',
                    'type' => 'url',
                    'config' => ['url' => 'https://example.com'],
                    'schedule' => ['cron' => '* * * * *'],
                    'notifications' => [
                        ['channel' => 'email', 'use' => 'admin_email'],
                    ],
                ]],
            ]]
        );
    }

    public function testNeitherChannelNorUseThrowsException(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessageMatches('/must have either/');

        $this->processor->processConfiguration(
            $this->configuration,
            [[
                'rules' => [[
                    'name' => 'Test',
                    'type' => 'url',
                    'config' => ['url' => 'https://example.com'],
                    'schedule' => ['cron' => '* * * * *'],
                    'notifications' => [
                        ['config' => ['foo' => 'bar']],
                    ],
                ]],
            ]]
        );
    }

    public function testMixedInlineAndProfileNotificationsAreValid(): void
    {
        $config = $this->processor->processConfiguration(
            $this->configuration,
            [[
                'notification_profiles' => [
                    'admin_email' => ['channel' => 'email'],
                ],
                'rules' => [[
                    'name' => 'Test',
                    'type' => 'url',
                    'config' => ['url' => 'https://example.com'],
                    'schedule' => ['cron' => '* * * * *'],
                    'notifications' => [
                        ['use' => 'admin_email'],
                        ['channel' => 'slack', 'config' => ['webhook_url' => 'https://hooks.slack.com/x']],
                    ],
                ]],
            ]]
        );

        $this->assertCount(2, $config['rules'][0]['notifications']);
        $this->assertSame('admin_email', $config['rules'][0]['notifications'][0]['use']);
        $this->assertSame('slack', $config['rules'][0]['notifications'][1]['channel']);
    }
}
