<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\DependencyInjection;

use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\DependencyInjection\SymfonyOpenSystemMonitorExtension;

/**
 * Tests the compile-time notification profile resolver in SymfonyOpenSystemMonitorExtension.
 *
 * We use reflection to access the private resolveNotificationProfiles() method directly,
 * keeping tests fast and decoupled from the full container compilation process.
 */
class ExtensionResolverTest extends TestCase
{
    private SymfonyOpenSystemMonitorExtension $extension;
    private \ReflectionMethod $resolver;

    protected function setUp(): void
    {
        $this->extension = new SymfonyOpenSystemMonitorExtension();
        $this->resolver = new \ReflectionMethod($this->extension, 'resolveNotificationProfiles');
        $this->resolver->setAccessible(true);
    }

    public function testInlineChannelNotificationIsPassedThrough(): void
    {
        $rules = [[
            'name' => 'Test Rule',
            'notifications' => [
                ['channel' => 'email', 'config' => ['to' => 'a@b.com'], 'use' => null],
            ],
        ]];

        $resolved = $this->resolver->invoke($this->extension, $rules, []);

        $this->assertSame('email', $resolved[0]['notifications'][0]['channel']);
        $this->assertSame(['to' => 'a@b.com'], $resolved[0]['notifications'][0]['config']);
    }

    public function testUseReferenceIsResolvedToProfileData(): void
    {
        $profiles = [
            'admin_email' => ['channel' => 'email', 'config' => ['to' => 'admin@example.com']],
        ];

        $rules = [[
            'name' => 'Test Rule',
            'notifications' => [
                ['channel' => null, 'use' => 'admin_email', 'config' => []],
            ],
        ]];

        $resolved = $this->resolver->invoke($this->extension, $rules, $profiles);

        $this->assertSame('email', $resolved[0]['notifications'][0]['channel']);
        $this->assertSame(['to' => 'admin@example.com'], $resolved[0]['notifications'][0]['config']);
        $this->assertNull($resolved[0]['notifications'][0]['use']);
    }

    public function testUseReferenceWithEmptyProfileConfigDefaultsToEmptyArray(): void
    {
        $profiles = [
            'simple_email' => ['channel' => 'email', 'config' => []],
        ];

        $rules = [[
            'name' => 'Test Rule',
            'notifications' => [
                ['channel' => null, 'use' => 'simple_email', 'config' => []],
            ],
        ]];

        $resolved = $this->resolver->invoke($this->extension, $rules, $profiles);

        $this->assertSame('email', $resolved[0]['notifications'][0]['channel']);
        $this->assertSame([], $resolved[0]['notifications'][0]['config']);
    }

    public function testMixedInlineAndProfileNotificationsAreResolvedCorrectly(): void
    {
        $profiles = [
            'admin_email' => ['channel' => 'email', 'config' => ['to' => 'admin@example.com']],
            'team_slack' => ['channel' => 'slack', 'config' => ['webhook_url' => 'https://hooks.slack.com/x']],
        ];

        $rules = [[
            'name' => 'Mixed Rule',
            'notifications' => [
                ['channel' => null, 'use' => 'admin_email', 'config' => []],
                ['channel' => null, 'use' => 'team_slack', 'config' => []],
                ['channel' => 'discord', 'use' => null, 'config' => ['webhook_url' => 'https://discord.com/x']],
            ],
        ]];

        $resolved = $this->resolver->invoke($this->extension, $rules, $profiles);

        $notifications = $resolved[0]['notifications'];
        $this->assertCount(3, $notifications);

        $this->assertSame('email', $notifications[0]['channel']);
        $this->assertSame(['to' => 'admin@example.com'], $notifications[0]['config']);

        $this->assertSame('slack', $notifications[1]['channel']);
        $this->assertSame('https://hooks.slack.com/x', $notifications[1]['config']['webhook_url']);

        // Inline channel must remain unchanged
        $this->assertSame('discord', $notifications[2]['channel']);
        $this->assertSame('https://discord.com/x', $notifications[2]['config']['webhook_url']);
    }

    public function testMultipleRulesAreEachResolved(): void
    {
        $profiles = [
            'admin_email' => ['channel' => 'email', 'config' => ['to' => 'admin@example.com']],
        ];

        $rules = [
            [
                'name' => 'Rule A',
                'notifications' => [
                    ['channel' => null, 'use' => 'admin_email', 'config' => []],
                ],
            ],
            [
                'name' => 'Rule B',
                'notifications' => [
                    ['channel' => null, 'use' => 'admin_email', 'config' => []],
                ],
            ],
        ];

        $resolved = $this->resolver->invoke($this->extension, $rules, $profiles);

        $this->assertSame('email', $resolved[0]['notifications'][0]['channel']);
        $this->assertSame('email', $resolved[1]['notifications'][0]['channel']);
    }

    public function testRuleWithoutNotificationsKeyIsSkipped(): void
    {
        $rules = [[
            'name' => 'No Notifications Rule',
            // no 'notifications' key
        ]];

        // Should not throw
        $resolved = $this->resolver->invoke($this->extension, $rules, []);

        $this->assertArrayNotHasKey('notifications', $resolved[0]);
    }

    public function testUndefinedProfileThrowsInvalidArgumentException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/"undefined_profile"/');
        $this->expectExceptionMessageMatches('/not defined in "notification_profiles"/');

        $rules = [[
            'name' => 'Broken Rule',
            'notifications' => [
                ['channel' => null, 'use' => 'undefined_profile', 'config' => []],
            ],
        ]];

        $this->resolver->invoke($this->extension, $rules, []);
    }

    public function testErrorMessageContainsAvailableProfiles(): void
    {
        $profiles = [
            'admin_email' => ['channel' => 'email', 'config' => []],
            'team_slack' => ['channel' => 'slack', 'config' => []],
        ];

        $rules = [[
            'name' => 'Broken Rule',
            'notifications' => [
                ['channel' => null, 'use' => 'does_not_exist', 'config' => []],
            ],
        ]];

        try {
            $this->resolver->invoke($this->extension, $rules, $profiles);
            $this->fail('Expected InvalidArgumentException was not thrown.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('admin_email', $e->getMessage());
            $this->assertStringContainsString('team_slack', $e->getMessage());
            $this->assertStringContainsString('Broken Rule', $e->getMessage());
        }
    }

    public function testEmptyRulesArrayReturnsEmptyArray(): void
    {
        $resolved = $this->resolver->invoke($this->extension, [], []);

        $this->assertSame([], $resolved);
    }
}
