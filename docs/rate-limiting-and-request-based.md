# Notification Rate Limiting & Request-Based Monitoring

## Rate Limiting

Prevent notification spam by limiting the number of notifications per channel per hour.

### Configuration

```yaml
# config/packages/symfony_open_system_monitor.yaml
symfony_open_system_monitor:
    rate_limits:
        email: 500       # 500 emails per hour (default)
        telegram: 100    # 100 messages per hour
        slack: 100       # 100 messages per hour
        discord: 100     # 100 messages per hour
        webhook: 100     # 100 requests per hour
        sms: 50          # 50 SMS per hour (default - lower due to cost)
```

### Features

- **Per-channel limits**: Different limits for each notification channel
- **Per-rule tracking**: Limits are tracked separately for each rule
- **1-hour rolling window**: Counters reset after 1 hour
- **Automatic cleanup**: Expired counters are cleaned up automatically
- **Logging**: Rate limit exceeded events are logged

### Example Scenario

```yaml
# api_health rule
rules:
    - name: "API Health Check"
      type: url
      config:
          url: "https://api.example.com/health"
      schedule:
          cron: "*/1 * * * *"  # Every minute
      notifications:
          - channel: email
            config:
                to: '%env(MONITOR_EMAIL_TO)%'
          - channel: sms
            config:
                to: '%env(MONITOR_SMS_TO)%'
                token: '%env(SMSAPI_TOKEN)%'
  
# With defaults:
# - Email: can send up to 500 notifications/hour
# - SMS: can send up to 50 notifications/hour
#
# If api_health fails every minute:
# - First 50 minutes: Both email and SMS sent
# - After 50 minutes: Only email sent (SMS limit reached)
# - After 500 minutes: No notifications (both limits reached)
# - After 1 hour from first send: Counters reset
```

### Programmatic Access

```php
use SymfonyOpenSystemMonitor\RateLimit\NotificationRateLimiter;

// Check if can send
$canSend = $rateLimiter->canSend('email', 'api_health');

// Get remaining quota
$remaining = $rateLimiter->getRemainingQuota('sms', 'database_check');

// Get current count
$count = $rateLimiter->getCurrentCount('slack', 'user_activity');

// Reset counter
$rateLimiter->reset('email', 'api_health');

// Reset all counters
$rateLimiter->resetAll();
```

---

## Request-Based Monitoring

Execute monitoring rules based on request count instead of cron schedule.

### Why Use Request-Based Monitoring?

- **No cron required**: Perfect for shared hosting without cron access
- **Traffic-proportional**: More traffic = more frequent checks
- **Simple setup**: Just handle requests, monitoring runs automatically
- **Resource efficient**: Only runs when your application is active

### Configuration

```yaml
# config/packages/symfony_open_system_monitor.yaml
symfony_open_system_monitor:
    request_based:
        enabled: true
        execute_every: 100  # Execute rules every 100 requests
```

### How It Works

1. **Kernel Event**: Listens to `kernel.terminate` event
2. **Counter**: Increments counter on each request
3. **Execution**: When counter reaches threshold, execute scheduled rules
4. **Reset**: Counter resets to 0 after execution

### Example Configurations

**High-Traffic Site** (1M requests/day):
```yaml
request_based:
  enabled: true
  execute_every: 1000  # ~1000 times/day = every ~90 seconds
```

**Medium-Traffic Site** (100K requests/day):
```yaml
request_based:
  enabled: true
  execute_every: 100  # ~1000 times/day = every ~90 seconds
```

**Low-Traffic Site** (10K requests/day):
```yaml
request_based:
  enabled: true
  execute_every: 10  # ~1000 times/day = every ~90 seconds
```

### Event Subscriber

The `RequestMonitorSubscriber` automatically:
- Tracks request counter
- Persists counter to filesystem
- Executes rules at specified interval
- Logs execution details

### Monitoring Status

```php
use SymfonyOpenSystemMonitor\EventSubscriber\RequestMonitorSubscriber;

// Get current counter
$currentCount = $subscriber->getCurrentCount();

// Get remaining requests until execution
$remaining = $subscriber->getRemainingRequests();

// Check if enabled
$isEnabled = $subscriber->isEnabled();

// Get execution interval
$interval = $subscriber->getExecutionInterval();

// Reset counter manually
$subscriber->resetCounter();
```

### Combining with Cron

You can use both simultaneously:

```yaml
symfony_open_system_monitor:
    # Cron-based (primary)
    scheduler:
        lock_timeout: 3600
  
    # Request-based (backup)
    request_based:
        enabled: true
        execute_every: 500
```

**Benefits**:
- Rules execute via cron normally
- If cron fails, request-based ensures monitoring continues
- Redundancy for critical applications

### Performance Considerations

**Low overhead**:
- File I/O only on counter increment (very fast)
- Monitoring execution runs AFTER response sent (kernel.terminate)
- No impact on request response time

**Tuning**:
```yaml
request_based:
  enabled: true
  execute_every: 1000  # Higher = less frequent execution, lower overhead
```

### Disabling Request-Based Monitoring

```yaml
symfony_open_system_monitor:
    request_based:
        enabled: false  # Disabled by default
```

Or remove the configuration entirely.

---

## Combined Example

```yaml
# config/packages/symfony_open_system_monitor.yaml
symfony_open_system_monitor:
    storage:
        log_storage: database
        alert_state_storage: database
  
    # Rate limiting
    rate_limits:
        email: 500      # Reduce email limit
        sms: 50         # Reduce SMS limit
        slack: 200      # Increase Slack limit
  
    # Request-based monitoring
    request_based:
        enabled: true
        execute_every: 200
  
    # Rules
    rules:
        - name: "API Health Check"
          type: url
          config:
              url: "https://api.example.com/health"
          schedule:
              cron: "*/5 * * * *"
              notify_on_recovery: true
          notifications:
              - channel: email
                config:
                    to: '%env(MONITOR_EMAIL_TO)%'
              - channel: slack
                config:
                    webhook_url: '%env(SLACK_WEBHOOK_URL)%'
```

This configuration:
- Limits emails to 500/hour, SMS to 50/hour
- Executes monitoring every 200 requests
- Sends notifications via email and Slack
- Both channels will be rate-limited independently

---

## Testing

### Rate Limiting Test

```php
use SymfonyOpenSystemMonitor\RateLimit\NotificationRateLimiter;

$limiter = new NotificationRateLimiter([
    'email' => 10,  // Low limit for testing
]);

// Simulate 15 notification attempts
for ($i = 1; $i <= 15; $i++) {
    if ($limiter->canSend('email', 'test_rule')) {
        echo "Notification $i: SENT\n";
        $limiter->recordSend('email', 'test_rule');
    } else {
        echo "Notification $i: BLOCKED (rate limit)\n";
    }
}

// Output:
// Notification 1-10: SENT
// Notification 11-15: BLOCKED (rate limit)
```

### Request-Based Monitoring Test

```bash
# Simulate 300 requests
for i in {1..300}; do
  curl http://localhost/
done

# Check logs for monitoring execution
tail -f var/log/dev.log | grep "Request-based monitoring"
# Should show 3 executions (every 100 requests)
```

---

## Best Practices

1. **Set realistic limits**: Base on expected failure frequency
2. **Use SMS sparingly**: Higher cost = lower limit
3. **Monitor rate limit logs**: Track when limits are hit
4. **Tune request interval**: Balance frequency vs. overhead
5. **Test in staging**: Verify limits work as expected
