<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use SymfonyOpenSystemMonitor\ConditionEvaluator\ConditionEvaluatorInterface;
use SymfonyOpenSystemMonitor\MonitorType\MonitorTypeInterface;
use SymfonyOpenSystemMonitor\NotificationChannel\NotificationChannelInterface;

class SymfonyOpenSystemMonitorExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new \SymfonyOpenSystemMonitor\Config\Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        // Load services
        $loader = new YamlFileLoader(
            $container,
            new FileLocator(__DIR__.'/../../config')
        );
        $loader->load('services.yaml');

        // Auto-tag interfaces for auto-discovery
        $container->registerForAutoconfiguration(MonitorTypeInterface::class)
            ->addTag('monitor.type');

        $container->registerForAutoconfiguration(NotificationChannelInterface::class)
            ->addTag('notification.channel');

        $container->registerForAutoconfiguration(ConditionEvaluatorInterface::class)
            ->addTag('condition.evaluator');

        // Set parameters from configuration
        $container->setParameter('monitor.config', $config);
        $container->setParameter('monitor.storage.log_storage', $config['storage']['log_storage']);
        $container->setParameter('monitor.storage.alert_state_storage', $config['storage']['alert_state_storage']);
        $container->setParameter('monitor.storage.filesystem', $config['storage']['filesystem']);
        $container->setParameter('monitor.storage.redis', $config['storage']['redis']);
        $container->setParameter('monitor.scheduler', $config['scheduler']);
        $container->setParameter('monitor.status_page', $config['status_page']);

        // Resolve 'use: profile_name' references in rules (compile-time)
        $profiles = $config['notification_profiles'] ?? [];
        $resolvedRules = $this->resolveNotificationProfiles($config['rules'] ?? [], $profiles);

        $container->setParameter('monitor.notification_profiles', $profiles);
        $container->setParameter('monitor.rules', $resolvedRules);

        // Additional parameters needed by services
        $container->setParameter('monitor.request_based.enabled', $config['request_based']['enabled']);
        $container->setParameter('monitor.request_based.execute_every', $config['request_based']['execute_every']);
        $container->setParameter('monitor.rate_limits', $config['rate_limits']);
        $container->setParameter('monitor.template_paths', $config['template_paths']);

        // Filesystem storage parameters
        $container->setParameter('monitor.storage.filesystem.log_path', $config['storage']['filesystem']['log_path']);
        $container->setParameter('monitor.storage.filesystem.alert_state_path', $config['storage']['filesystem']['alert_state_path']);

        // Redis storage parameters
        $container->setParameter('monitor.storage.redis.dsn', $config['storage']['redis']['dsn']);
        $container->setParameter('monitor.storage.redis.key_prefix', $config['storage']['redis']['key_prefix']);
        $container->setParameter('monitor.storage.redis.ttl', $config['storage']['redis']['ttl']);

        // Create storage aliases based on configuration
        $logStorageType = $config['storage']['log_storage'];
        $alertStateStorageType = $config['storage']['alert_state_storage'];

        $container->setAlias('monitor.log_storage', 'monitor.'.$logStorageType.'.log_storage');
        $container->setAlias('monitor.alert_state_storage', 'monitor.'.$alertStateStorageType.'.alert_state_storage');
    }

    public function getAlias(): string
    {
        return 'symfony_open_system_monitor';
    }

    /**
     * Resolves 'use: profile_name' references in rule notifications to their full channel configuration.
     *
     * This runs at compile-time (container build), so the resolved rules are stored as plain arrays
     * in container parameters. RuleEngine receives already-resolved data and requires no changes.
     *
     * @param array<array<mixed>>         $rules    Parsed rules from configuration
     * @param array<string, array<mixed>> $profiles Parsed notification_profiles from configuration
     *
     * @return array<array<mixed>>
     *
     * @throws \InvalidArgumentException When a referenced profile does not exist
     */
    private function resolveNotificationProfiles(array $rules, array $profiles): array
    {
        foreach ($rules as &$rule) {
            if (! isset($rule['notifications'])) {
                continue;
            }

            foreach ($rule['notifications'] as &$notification) {
                if (isset($notification['use'])) {
                    $profileName = $notification['use'];

                    if (! array_key_exists($profileName, $profiles)) {
                        throw new \InvalidArgumentException(sprintf('Notification profile "%s" referenced in rule "%s" is not defined in "notification_profiles". Available profiles: [%s].', $profileName, $rule['name'] ?? '(unknown)', implode(', ', array_keys($profiles))));
                    }

                    // Replace 'use' reference with the full profile definition
                    $notification = [
                        'channel' => $profiles[$profileName]['channel'],
                        'config' => $profiles[$profileName]['config'] ?? [],
                        'use' => null,
                    ];
                }
            }
            unset($notification);
        }
        unset($rule);

        return $rules;
    }
}
