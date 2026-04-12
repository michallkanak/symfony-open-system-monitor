# API Reference

Developer reference for Symfony Open System Monitor interfaces and classes.

## Core Interfaces

### MonitorTypeInterface

Interface for all monitor type implementations.

```php
namespace SymfonyOpenSystemMonitor\MonitorType;

interface MonitorTypeInterface
{
    /**
     * Get the unique name of this monitor type
     *
     * @return string
     */
    public function getName(): string;
    
    /**
     * Execute the monitoring check
     *
     * @param array $config Monitor-specific configuration
     * @return MonitorResult
     * @throws \Exception If monitoring fails
     */
    public function execute(array $config): MonitorResult;
    
    /**
     * Check if this monitor supports the given type
     *
     * @param string $type Monitor type identifier
     * @return bool
     */
    public function supports(string $type): bool;
}
```

**Example Implementation:**

```php
class HealthCheckMonitor implements MonitorTypeInterface
{
    public function getName(): string
    {
        return 'health_check';
    }
    
    public function supports(string $type): bool
    {
        return $type === 'health_check';
    }
    
    public function execute(array $config): MonitorResult
    {
        // Your monitoring logic
        return new MonitorResult(
            success: true,
            message: 'Service is healthy'
        );
    }
}
```

---

### NotificationChannelInterface

Interface for notification channel implementations.

```php
namespace SymfonyOpenSystemMonitor\NotificationChannel;

interface NotificationChannelInterface
{
    /**
     * Get the unique name of this notification channel
     *
     * @return string
     */
    public function getName(): string;
    
    /**
     * Send a notification
     *
     * @param Notification $notification The notification to send
     * @param array $config Channel-specific configuration
     * @return void
     * @throws \Exception If sending fails
     */
    public function send(Notification $notification, array $config): void;
    
    /**
     * Check if this channel supports the given type
     *
     * @param string $channel Channel type identifier
     * @return bool
     */
    public function supports(string $channel): bool;
}
```

**Example Implementation:**

```php
class PushNotificationChannel implements NotificationChannelInterface
{
    public function getName(): string
    {
        return 'push';
    }
    
    public function supports(string $channel): bool
    {
        return $channel === 'push';
    }
    
    public function send(Notification $notification, array $config): void
    {
        $token = $config['device_token'];
        // Send push notification
    }
}
```

---

### ConditionEvaluatorInterface

Interface for condition evaluator implementations.

```php
namespace SymfonyOpenSystemMonitor\ConditionEvaluator;

interface ConditionEvaluatorInterface
{
    /**
     * Get the unique name of this evaluator
     *
     * @return string
     */
    public function getName(): string;
    
    /**
     * Evaluate the condition
     *
     * @param array $config Condition configuration
     * @param mixed|null $entity Optional entity context
     * @return ConditionResult
     * @throws \Exception If evaluation fails
     */
    public function evaluate(array $config, $entity = null): ConditionResult;
    
    /**
     * Check if this evaluator supports the given type
     *
     * @param string $type Condition type identifier
     * @return bool
     */
    public function supports(string $type): bool;
}
```

**Example Implementation:**

```php
class RateLimitEvaluator implements ConditionEvaluatorInterface
{
    public function getName(): string
    {
        return 'rate_limit';
    }
    
    public function supports(string $type): bool
    {
        return $type === 'rate_limit';
    }
    
    public function evaluate(array $config, $entity = null): ConditionResult
    {
        $rate = $this->calculateRate($config);
        $threshold = $config['threshold'];
        
        return new ConditionResult(
            passes: $rate <= $threshold,
            actualValue: $rate,
            expectedValue: $threshold,
            message: "Rate: {$rate} requests/second"
        );
    }
}
```

---

### LogStorageInterface

Interface for log storage backends.

```php
namespace SymfonyOpenSystemMonitor\Storage;

interface LogStorageInterface
{
    /**
     * Save a monitor log entry
     *
     * @param MonitorLog $log
     * @return void
     */
    public function save(MonitorLog $log): void;
    
    /**
     * Find logs for a specific rule
     *
     * @param string $ruleId
     * @param int $limit Maximum number of results
     * @return array<MonitorLog>
     */
    public function findByRule(string $ruleId, int $limit = 100): array;
    
    /**
     * Find recent logs across all rules
     *
     * @param int $limit Maximum number of results
     * @return array<MonitorLog>
     */
    public function findRecent(int $limit = 100): array;
    
    /**
     * Clean up old log entries
     *
     * @param int $olderThanDays Delete logs older than this many days
     * @return int Number of deleted entries
     */
    public function cleanup(int $olderThanDays): int;
}
```

---

### AlertStateStorageInterface

Interface for alert state storage backends.

```php
namespace SymfonyOpenSystemMonitor\Storage;

interface AlertStateStorageInterface
{
    /**
     * Get alert state for a rule
     *
     * @param string $ruleId
     * @return AlertState|null
     */
    public function get(string $ruleId): ?AlertState;
    
    /**
     * Save alert state
     *
     * @param AlertState $state
     * @return void
     */
    public function save(AlertState $state): void;
    
    /**
     * Check if alert state exists for a rule
     *
     * @param string $ruleId
     * @return bool
     */
    public function exists(string $ruleId): bool;
}
```

---

## Data Transfer Objects (DTOs)

### MonitorResult

Result of a monitoring check.

```php
namespace SymfonyOpenSystemMonitor\Core\Monitor;

class MonitorResult
{
    public function __construct(
        private bool $success,
        private string $message,
        private ?float $responseTime = null,
        private array $metadata = []
    ) {}
    
    public function isSuccess(): bool;
    public function getMessage(): string;
    public function getResponseTime(): ?float;
    public function getMetadata(): array;
    public function addMetadata(string $key, mixed $value): void;
}
```

**Usage:**

```php
$result = new MonitorResult(
    success: true,
    message: 'API responded successfully',
    responseTime: 123.45,
    metadata: [
        'status_code' => 200,
        'content_length' => 1024
    ]
);
```

---

### ConditionResult

Result of a condition evaluation.

```php
namespace SymfonyOpenSystemMonitor\Core\ConditionEvaluator;

class ConditionResult
{
    public function __construct(
        private bool $passes,
        private mixed $actualValue,
        private mixed $expectedValue,
        private string $message
    ) {}
    
    public function passes(): bool;
    public function getActualValue(): mixed;
    public function getExpectedValue(): mixed;
    public function getMessage(): string;
}
```

**Usage:**

```php
$result = new ConditionResult(
    passes: false,
    actualValue: 150,
    expectedValue: 100,
    message: 'Count exceeds threshold: 150 > 100'
);
```

---

### Notification

Notification message to be sent.

```php
namespace SymfonyOpenSystemMonitor\Core\Notification;

class Notification
{
    public function __construct(
        private string $title,
        private string $message,
        private string $ruleName,
        private string $status,        // 'success', 'failure', 'warning'
        private array $metadata = []
    ) {}
    
    public function getTitle(): string;
    public function getMessage(): string;
    public function getRuleName(): string;
    public function getStatus(): string;
    public function isSuccess(): bool;
    public function isFailure(): bool;
    public function getMetadata(): array;
}
```

**Usage:**

```php
$notification = new Notification(
    title: 'Monitor Alert',
    message: 'API is down',
    ruleName: 'API Health Check',
    status: 'failure',
    metadata: [
        'response_time' => null,
        'error' => 'Connection timeout'
    ]
);
```

---

## Core Services

### RuleEngine

Main service for rule evaluation and execution.

```php
namespace SymfonyOpenSystemMonitor\Core\RuleEngine;

class RuleEngine
{
    /**
     * Load all configured rules
     *
     * @return array<Rule>
     */
    public function loadRules(): array;
    
    /**
     * Execute a specific rule
     *
     * @param Rule $rule
     * @return MonitorResult
     */
    public function executeRule(Rule $rule): MonitorResult;
    
    /**
     * Process monitoring result and trigger notifications if needed
     *
     * @param Rule $rule
     * @param MonitorResult $result
     * @return void
     */
    public function processResult(Rule $rule, MonitorResult $result): void;
}
```

---

### CronScheduler

Cron expression parsing and scheduling.

```php
namespace SymfonyOpenSystemMonitor\Core\Scheduler;

class CronScheduler
{
    /**
     * Check if a rule should run at the given time
     *
     * @param string $cronExpression
     * @param \DateTimeInterface|null $at
     * @return bool
     */
    public function shouldRun(string $cronExpression, ?\DateTimeInterface $at = null): bool;
    
    /**
     * Get next run time for a cron expression
     *
     * @param string $cronExpression
     * @return \DateTimeInterface
     */
    public function getNextRunTime(string $cronExpression): \DateTimeInterface;
    
    /**
     * Parse and validate cron expression
     *
     * @param string $cronExpression
     * @return bool
     * @throws \InvalidArgumentException If expression is invalid
     */
    public function isValidExpression(string $cronExpression): bool;
}
```

**Usage:**

```php
$scheduler = $container->get(CronScheduler::class);

if ($scheduler->shouldRun('*/5 * * * *')) {
    // Execute monitoring
}

$next = $scheduler->getNextRunTime('0 0 * * *');
// DateTimeInterface representing next midnight
```

---

## Entities

### MonitorLog

```php
namespace SymfonyOpenSystemMonitor\Entity;

class MonitorLog
{
    private ?int $id = null;
    private string $ruleId;
    private \DateTimeInterface $timestamp;
    private bool $success;
    private ?float $responseTime;
    private ?string $message;
    private array $metadata = [];
    
    // Getters and setters...
}
```

---

### AlertState

```php
namespace SymfonyOpenSystemMonitor\Entity;

class AlertState
{
    private ?int $id = null;
    private string $ruleId;
    private string $currentState;      // 'ok', 'warning', 'failure'
    private ?\DateTimeInterface $lastNotificationAt;
    private int $failureCount = 0;
    private ?\DateTimeInterface $firstFailureAt;
    private ?\DateTimeInterface $lastCheckAt;
    
    // Getters and setters...
    
    public function isOk(): bool;
    public function isWarning(): bool;
    public function isFailure(): bool;
    public function markAsFailure(): void;
    public function markAsRecovered(): void;
    public function shouldRemind(int $intervalSeconds): bool;
}
```

---

## Events

### MonitorResultEvent

Dispatched after a monitor executes.

```php
namespace SymfonyOpenSystemMonitor\Event;

use Symfony\Contracts\EventDispatcher\Event;

class MonitorResultEvent extends Event
{
    public function __construct(
        private Rule $rule,
        private MonitorResult $result
    ) {}
    
    public function getRule(): Rule;
    public function getResult(): MonitorResult;
}
```

**Example Subscriber:**

```php
class MonitorEventSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            MonitorResultEvent::class => 'onMonitorResult',
        ];
    }
    
    public function onMonitorResult(MonitorResultEvent $event): void
    {
        $result = $event->getResult();
        // Process result
    }
}
```

---

### NotificationSentEvent

Dispatched after a notification is sent.

```php
namespace SymfonyOpenSystemMonitor\Event;

class NotificationSentEvent extends Event
{
    public function __construct(
        private Notification $notification,
        private string $channel,
        private bool $success
    ) {}
    
    public function getNotification(): Notification;
    public function getChannel(): string;
    public function wasSuccessful(): bool;
}
```

---

## Service Tags

| Tag | Interface | Purpose |
|-----|-----------|---------|
| `monitor.type` | `MonitorTypeInterface` | Auto-discover monitor types |
| `notification.channel` | `NotificationChannelInterface` | Auto-discover notification channels |
| `condition.evaluator` | `ConditionEvaluatorInterface` | Auto-discover condition evaluators |

**Example Service Definition:**

```yaml
services:
    App\Monitor\CustomMonitor:
        tags:
            - { name: 'monitor.type' }
    
    App\Notification\CustomChannel:
        tags:
            - { name: 'notification.channel' }
```

---

## Console Commands

### monitor:run

Execute monitoring checks.

```bash
php bin/console monitor:run [options]

Options:
  --verbose, -v    Show detailed output
  --rule=RULE      Run specific rule only
  --dry-run        Don't send notifications
```

**Usage:**

```bash
# Run all rules
php bin/console monitor:run

# Run in verbose mode
php bin/console monitor:run -v

# Run specific rule
php bin/console monitor:run --rule="API Health Check"

# Dry run (no notifications)
php bin/console monitor:run --dry-run
```

---

### monitor:logs:cleanup

Clean up old monitoring logs.

```bash
php bin/console monitor:logs:cleanup [options]

Options:
  --days=DAYS     Number of days to keep (default: 30)
  --dry-run       Preview what would be deleted without deleting
```

**Usage:**

```bash
# Delete logs older than 30 days (default)
php bin/console monitor:logs:cleanup

# Delete logs older than 7 days
php bin/console monitor:logs:cleanup --days=7

# Preview what would be deleted
php bin/console monitor:logs:cleanup --dry-run
```

---

## Type Hints

```php
// Rule configuration array structure
array {
    name: string,
    type: string,
    config: array,
    schedule: array {
        cron: string,
        remind_on_failure?: bool,
        remind_interval?: int,
        notify_on_recovery?: bool
    },
    notifications: array<array {
        channel: string,
        config: array
    }>
}
```

## Best Practices

1. **Always implement interfaces completely**
2. **Use dependency injection for services**
3. **Handle exceptions gracefully in monitor types**
4. **Return meaningful messages in MonitorResult**
5. **Use metadata for additional context**
6. **Tag services appropriately for auto-discovery**
7. **Write tests for custom implementations**

## Further Reading

- [Extending the Bundle](extending.md) - Create custom components
- [Configuration Reference](configuration.md) - All config options
- [Usage Examples](usage-examples.md) - Real-world examples
