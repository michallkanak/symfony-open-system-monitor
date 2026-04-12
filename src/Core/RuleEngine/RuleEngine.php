<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Core\RuleEngine;

use Psr\Log\LoggerInterface;
use SymfonyOpenSystemMonitor\Core\Monitor\MonitorResult;
use SymfonyOpenSystemMonitor\Core\Notification\Notification;
use SymfonyOpenSystemMonitor\Core\RuleEngineInterface;
use SymfonyOpenSystemMonitor\Core\Scheduler\CronScheduler;
use SymfonyOpenSystemMonitor\Entity\AlertState;
use SymfonyOpenSystemMonitor\Entity\MonitorLog;
use SymfonyOpenSystemMonitor\MonitorType\MonitorTypeInterface;
use SymfonyOpenSystemMonitor\NotificationChannel\NotificationChannelInterface;
use SymfonyOpenSystemMonitor\RateLimit\NotificationRateLimiter;
use SymfonyOpenSystemMonitor\Storage\AlertStateStorageInterface;
use SymfonyOpenSystemMonitor\Storage\LogStorageInterface;

class RuleEngine implements RuleEngineInterface
{
    /** @var array<MonitorTypeInterface> */
    private array $monitorTypes = [];

    /** @var array<NotificationChannelInterface> */
    private array $notificationChannels = [];

    public function __construct(
        private array $rules,
        private CronScheduler $scheduler,
        private LogStorageInterface $logStorage,
        private AlertStateStorageInterface $alertStateStorage,
        private ?LoggerInterface $logger = null,
        private ?NotificationRateLimiter $rateLimiter = null,
        iterable $monitorTypes = [],
        iterable $notificationChannels = []
    ) {
        foreach ($monitorTypes as $monitorType) {
            $this->monitorTypes[$monitorType->getName()] = $monitorType;
        }

        foreach ($notificationChannels as $channel) {
            $this->notificationChannels[$channel->getName()] = $channel;
        }
    }

    /**
     * Load all configured rules.
     *
     * @return array<array>
     */
    public function loadRules(): array
    {
        return $this->rules;
    }

    /**
     * Execute all rules that are due.
     *
     * @return array<string, MonitorResult>
     */
    public function executeAllDueRules(): array
    {
        $results = [];

        foreach ($this->rules as $rule) {
            $cronExpression = $rule['schedule']['cron'];

            if ($this->scheduler->shouldRun($cronExpression)) {
                $this->logger?->info('Executing rule: {rule}', ['rule' => $rule['name']]);

                try {
                    $result = $this->executeRule($rule);
                    $results[$rule['name']] = $result;

                    $this->processResult($rule, $result);
                } catch (\Exception $e) {
                    $this->logger?->error('Rule execution failed: {rule}', [
                        'rule' => $rule['name'],
                        'error' => $e->getMessage(),
                    ]);

                    $result = new MonitorResult(
                        success: false,
                        message: sprintf('Execution failed: %s', $e->getMessage())
                    );
                    $results[$rule['name']] = $result;
                    $this->processResult($rule, $result);
                }
            }
        }

        return $results;
    }

    /**
     * Execute a specific rule.
     */
    public function executeRule(array $rule): MonitorResult
    {
        $type = $rule['type'];
        $config = $rule['config'];

        if (! isset($this->monitorTypes[$type])) {
            throw new \RuntimeException(sprintf('Monitor type "%s" not found', $type));
        }

        $monitorType = $this->monitorTypes[$type];

        return $monitorType->execute($config);
    }

    /**
     * Process monitoring result and trigger notifications if needed.
     */
    public function processResult(array $rule, MonitorResult $result): void
    {
        $ruleId = $this->getRuleId($rule);

        // Save log
        $log = new MonitorLog(
            ruleId: $ruleId,
            success: $result->isSuccess(),
            message: $result->getMessage(),
            responseTime: $result->getResponseTime(),
            metadata: $result->getMetadata()
        );
        $this->logStorage->save($log);

        // Get or create alert state
        $alertState = $this->alertStateStorage->get($ruleId);
        if (null === $alertState) {
            $alertState = new AlertState($ruleId);
        }

        $previousState = $alertState->getCurrentState();

        // Update alert state
        if ($result->isSuccess()) {
            if ('failure' === $previousState) {
                // Recovery detected
                $alertState->markAsRecovered();
                $this->alertStateStorage->save($alertState);

                if ($rule['schedule']['notify_on_recovery'] ?? false) {
                    $this->sendNotifications($rule, $result, 'recovery');
                }
            } else {
                $alertState->markAsRecovered();
                $this->alertStateStorage->save($alertState);
            }
        } else {
            // Failure detected
            $wasOk = $alertState->isOk();
            $alertState->markAsFailure();
            $this->alertStateStorage->save($alertState);

            $shouldNotify = false;

            if ($wasOk) {
                // First failure - always notify
                $shouldNotify = true;
            } elseif ($rule['schedule']['remind_on_failure'] ?? false) {
                // Check if reminder is due
                $remindInterval = $rule['schedule']['remind_interval'] ?? 3600;
                if ($alertState->shouldRemind($remindInterval)) {
                    $shouldNotify = true;
                }
            }

            if ($shouldNotify) {
                $alertState->markNotificationSent();
                $this->alertStateStorage->save($alertState);
                $this->sendNotifications($rule, $result, 'failure');
            }
        }
    }

    /**
     * Send notifications for a rule.
     */
    private function sendNotifications(array $rule, MonitorResult $result, string $status): void
    {
        $notification = new Notification(
            title: sprintf('Monitor Alert: %s', $rule['name']),
            message: $result->getMessage(),
            ruleName: $rule['name'],
            status: $status,
            metadata: $result->getMetadata()
        );

        foreach ($rule['notifications'] as $notificationConfig) {
            $channelName = $notificationConfig['channel'];
            $channelConfig = $notificationConfig['config'] ?? [];

            if (! isset($this->notificationChannels[$channelName])) {
                $this->logger?->warning('Notification channel not found: {channel}', [
                    'channel' => $channelName,
                ]);

                continue;
            }

            // Check rate limit
            if ($this->rateLimiter && ! $this->rateLimiter->canSend($channelName, $rule['name'])) {
                $this->logger?->warning('Rate limit exceeded for {channel} on rule {rule}', [
                    'channel' => $channelName,
                    'rule' => $rule['name'],
                    'remaining' => $this->rateLimiter->getRemainingQuota($channelName, $rule['name']),
                ]);

                continue;
            }

            try {
                $channel = $this->notificationChannels[$channelName];
                $channel->send($notification, $channelConfig);

                // Record successful send for rate limiting
                if ($this->rateLimiter) {
                    $this->rateLimiter->recordSend($channelName, $rule['name']);
                }

                $this->logger?->info('Notification sent via {channel} for rule {rule}', [
                    'channel' => $channelName,
                    'rule' => $rule['name'],
                ]);
            } catch (\Exception $e) {
                $this->logger?->error('Failed to send notification via {channel}: {error}', [
                    'channel' => $channelName,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Get unique rule ID.
     */
    private function getRuleId(array $rule): string
    {
        return md5($rule['name']);
    }
}
