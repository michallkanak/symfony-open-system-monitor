# Extending the Bundle

Learn how to extend Symfony Open System Monitor with custom components.

## Creating Custom Monitor Types

Monitor types define what to monitor and how to check it.

### Step 1: Implement the Interface

Create `src/Monitor/PingMonitorType.php`:

```php
<?php

namespace App\Monitor;

use SymfonyOpenSystemMonitor\MonitorType\MonitorTypeInterface;
use SymfonyOpenSystemMonitor\Core\Monitor\MonitorResult;

class PingMonitorType implements MonitorTypeInterface
{
    public function getName(): string
    {
        return 'ping';
    }

    public function supports(string $type): bool
    {
        return $type === 'ping';
    }

    public function execute(array $config): MonitorResult
    {
        $host = $config['host'] ?? throw new \InvalidArgumentException('Host is required');
        $timeout = $config['timeout'] ?? 5;

        // Execute ping command
        $output = [];
        exec("ping -c 1 -W {$timeout} {$host}", $output, $returnCode);

        $success = $returnCode === 0;
        $message = $success
            ? "Host {$host} is reachable"
            : "Host {$host} is unreachable";

        return new MonitorResult(
            success: $success,
            message: $message,
            responseTime: $this->extractResponseTime($output),
            metadata: ['output' => implode("\n", $output)]
        );
    }

    private function extractResponseTime(array $output): ?float
    {
        foreach ($output as $line) {
            if (preg_match('/time=([\d.]+)\s*ms/', $line, $matches)) {
                return (float) $matches[1];
            }
        }
        return null;
    }
}
```

### Step 2: Register as Service

In `config/services.yaml`:

```yaml
services:
  App\Monitor\PingMonitorType:
    tags: ["monitor.type"]
```

### Step 3: Use in Configuration

```yaml
symfony_open_system_monitor:
  rules:
    - name: "Ping Database Server"
      type: ping
      config:
        host: "db.example.com"
        timeout: 5
      schedule:
        cron: "*/5 * * * *"
      notifications:
        - channel: email
```

## Creating Custom Notification Channels

### Step 1: Implement the Interface

Create `src/Notification/DiscordChannel.php`:

```php
<?php

namespace App\Notification;

use SymfonyOpenSystemMonitor\NotificationChannel\NotificationChannelInterface;
use SymfonyOpenSystemMonitor\Core\Notification\Notification;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class DiscordChannel implements NotificationChannelInterface
{
    public function __construct(
        private HttpClientInterface $httpClient
    ) {}

    public function getName(): string
    {
        return 'discord';
    }

    public function supports(string $channel): bool
    {
        return $channel === 'discord';
    }

    public function send(Notification $notification, array $config): void
    {
        $webhookUrl = $config['webhook_url']
            ?? throw new \InvalidArgumentException('webhook_url is required');

        $username = $config['username'] ?? 'Monitor Bot';
        $color = $notification->isSuccess() ? 3066993 : 15158332; // Green or Red

        $payload = [
            'username' => $username,
            'embeds' => [[
                'title' => $notification->getTitle(),
                'description' => $notification->getMessage(),
                'color' => $color,
                'timestamp' => (new \DateTime())->format('c'),
                'fields' => [
                    [
                        'name' => 'Rule',
                        'value' => $notification->getRuleName(),
                        'inline' => true
                    ],
                    [
                        'name' => 'Status',
                        'value' => $notification->getStatus(),
                        'inline' => true
                    ]
                ]
            ]]
        ];

        $this->httpClient->request('POST', $webhookUrl, [
            'json' => $payload,
            'timeout' => 5
        ]);
    }
}
```

### Step 2: Register the Service

```yaml
services:
  App\Notification\DiscordChannel:
    arguments:
      $httpClient: "@http_client"
    tags: ["notification.channel"]
```

### Step 3: Use It

```yaml
notifications:
  - channel: discord
    config:
      webhook_url: "%env(DISCORD_WEBHOOK_URL)%"
      username: "My Monitor Bot"
```

## Creating Custom Condition Evaluators

### Step 1: Implement the Interface

Create `src/ConditionEvaluator/ActiveUsersEvaluator.php`:

```php
<?php

namespace App\ConditionEvaluator;

use SymfonyOpenSystemMonitor\ConditionEvaluator\ConditionEvaluatorInterface;
use SymfonyOpenSystemMonitor\Core\ConditionEvaluator\ConditionResult;
use Doctrine\ORM\EntityManagerInterface;

class ActiveUsersEvaluator implements ConditionEvaluatorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {}

    public function getName(): string
    {
        return 'active_users';
    }

    public function supports(string $type): bool
    {
        return $type === 'active_users';
    }

    public function evaluate(array $config, $entity = null): ConditionResult
    {
        $entityClass = $config['entity_class'];
        $timePeriod = $config['time_period'] ?? '15 minutes';
        $threshold = $config['threshold'];
        $operator = $config['operator'] ?? '>';

        $since = new \DateTime("-{$timePeriod}");

        $qb = $this->entityManager->createQueryBuilder();
        $count = $qb->select('COUNT(DISTINCT e.id)')
            ->from($entityClass, 'e')
            ->where('e.lastActivityAt > :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();

        $passes = $this->evaluateOperator($count, $operator, $threshold);

        return new ConditionResult(
            passes: $passes,
            actualValue: $count,
            expectedValue: $threshold,
            message: "Active users: {$count} (threshold: {$operator} {$threshold})"
        );
    }

    private function evaluateOperator($actual, string $operator, $expected): bool
    {
        return match ($operator) {
            '>' => $actual > $expected,
            '>=' => $actual >= $expected,
            '<' => $actual < $expected,
            '<=' => $actual <= $expected,
            '==' => $actual == $expected,
            '!=' => $actual != $expected,
            default => throw new \InvalidArgumentException("Unknown operator: {$operator}")
        };
    }
}
```

### Step 2: Register the Service

```yaml
services:
  App\ConditionEvaluator\ActiveUsersEvaluator:
    tags: ["condition.evaluator"]
```

### Step 3: Use in Rules

```yaml
- name: "Active User Check"
  type: entity
  config:
    entity_class: "App\\Entity\\User"
    conditions:
      - type: "active_users"
        time_period: "5 minutes"
        operator: "<"
        threshold: 10
  schedule:
    cron: "*/5 * * * *"
  notifications:
    - channel: email
```

## Creating Custom Storage Backends

### Example: MongoDB Storage

Implement `LogStorageInterface`:

```php
<?php

namespace App\Storage;

use SymfonyOpenSystemMonitor\Storage\LogStorageInterface;
use SymfonyOpenSystemMonitor\Entity\MonitorLog;
use MongoDB\Client;

class MongoDbLogStorage implements LogStorageInterface
{
    private $collection;

    public function __construct(string $connectionString, string $database)
    {
        $client = new Client($connectionString);
        $this->collection = $client->selectDatabase($database)
            ->selectCollection('monitor_logs');
    }

    public function save(MonitorLog $log): void
    {
        $this->collection->insertOne([
            'rule_id' => $log->getRuleId(),
            'timestamp' => $log->getTimestamp(),
            'success' => $log->isSuccess(),
            'response_time' => $log->getResponseTime(),
            'message' => $log->getMessage(),
            'created_at' => new \MongoDB\BSON\UTCDateTime()
        ]);
    }

    public function findByRule(string $ruleId, int $limit = 100): array
    {
        $cursor = $this->collection->find(
            ['rule_id' => $ruleId],
            [
                'limit' => $limit,
                'sort' => ['created_at' => -1]
            ]
        );

        return iterator_to_array($cursor);
    }

    public function findRecent(int $limit = 100): array
    {
        $cursor = $this->collection->find(
            [],
            [
                'limit' => $limit,
                'sort' => ['created_at' => -1]
            ]
        );

        return iterator_to_array($cursor);
    }

    public function cleanup(int $olderThanDays): int
    {
        $date = new \DateTime("-{$olderThanDays} days");
        $result = $this->collection->deleteMany([
            'created_at' => [
                '$lt' => new \MongoDB\BSON\UTCDateTime($date)
            ]
        ]);

        return $result->getDeletedCount();
    }
}
```

Register and configure:

```yaml
services:
  App\Storage\MongoDbLogStorage:
    arguments:
      $connectionString: "%env(MONGODB_URL)%"
      $database: "monitoring"

symfony_open_system_monitor:
  storage:
    log_storage: 'App\Storage\MongoDbLogStorage'
```

## Adding Custom Result Processors

Process monitoring results before notification:

```php
<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use SymfonyOpenSystemMonitor\Event\MonitorResultEvent;

class MonitorResultSubscriber implements EventSubscriberInterface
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
        $rule = $event->getRule();

        // Add custom metadata
        $result->addMetadata('processed_by', self::class);
        $result->addMetadata('environment', $_ENV['APP_ENV']);

        // Enrich notifications
        if (!$result->isSuccess()) {
            // Send to external monitoring service
            $this->sendToDatadog($result, $rule);
        }
    }

    private function sendToDatadog($result, $rule): void
    {
        // Implementation...
    }
}
```

## Creating Status Page Extensions

Add custom widgets to the status page:

```php
<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class MonitoringExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('monitor_uptime_percentage', [$this, 'getUptimePercentage']),
            new TwigFunction('monitor_avg_response_time', [$this, 'getAvgResponseTime']),
        ];
    }

    public function getUptimePercentage(string $ruleId, int $days = 30): float
    {
        // Calculate uptime percentage over the period
        // Implementation...
        return 99.9;
    }

    public function getAvgResponseTime(string $ruleId, int $hours = 24): float
    {
        // Calculate average response time
        // Implementation...
        return 123.45;
    }
}
```

Use in templates:

```twig
{# templates/monitoring/custom_status.html.twig #}
<div class="stats">
    <div>Uptime: {{ monitor_uptime_percentage(rule.id, 30) }}%</div>
    <div>Avg Response: {{ monitor_avg_response_time(rule.id, 24) }}ms</div>
</div>
```

## Best Practices

1. **Dependency Injection**: Use constructor injection for dependencies
2. **Interface Compliance**: Always implement the required interfaces
3. **Error Handling**: Handle exceptions gracefully
4. **Testing**: Write unit tests for custom components
5. **Documentation**: Document configuration options
6. **Tagging**: Use proper service tags for auto-discovery

## Service Tags Reference

| Component            | Tag                    | Interface                      |
| -------------------- | ---------------------- | ------------------------------ |
| Monitor Type         | `monitor.type`         | `MonitorTypeInterface`         |
| Notification Channel | `notification.channel` | `NotificationChannelInterface` |
| Condition Evaluator  | `condition.evaluator`  | `ConditionEvaluatorInterface`  |
| Log Storage          | (configured directly)  | `LogStorageInterface`          |
| Alert State Storage  | (configured directly)  | `AlertStateStorageInterface`   |

## Testing Custom Components

```php
<?php

namespace App\Tests\Monitor;

use App\Monitor\PingMonitorType;
use PHPUnit\Framework\TestCase;

class PingMonitorTypeTest extends TestCase
{
    private PingMonitorType $monitorType;

    protected function setUp(): void
    {
        $this->monitorType = new PingMonitorType();
    }

    public function testSupportsType(): void
    {
        $this->assertTrue($this->monitorType->supports('ping'));
        $this->assertFalse($this->monitorType->supports('url'));
    }

    public function testExecuteSuccessful(): void
    {
        $config = ['host' => '8.8.8.8', 'timeout' => 5];
        $result = $this->monitorType->execute($config);

        $this->assertTrue($result->isSuccess());
        $this->assertNotNull($result->getResponseTime());
    }
}
```

## Contributing Your Extensions

If you've created a useful extension, consider sharing it by pull request.

## Next Steps

- [API Reference](api-reference.md) - Detailed API documentation
- [Configuration Reference](configuration.md) - All configuration options
