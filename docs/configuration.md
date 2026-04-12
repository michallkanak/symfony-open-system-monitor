# Configuration Reference

Complete reference for all configuration options in Symfony Open System Monitor.

## Basic Structure

```yaml
symfony_open_system_monitor:
    enable_database_rules: true|false
    storage: { ... }
    scheduler: { ... }
    status_page: { ... }
    notification_profiles: { ... }  # optional — named notification profiles
    rules: [ ... ]
```

## Storage Configuration

### Database Storage

```yaml
symfony_open_system_monitor:
    storage:
        log_storage: database
        alert_state_storage: database
```

**Requirements:** Doctrine ORM installed and configured.

### Filesystem Storage

```yaml
symfony_open_system_monitor:
    storage:
        log_storage: filesystem
        alert_state_storage: filesystem
        filesystem:
            log_path: '%kernel.project_dir%/var/monitoring/logs'
            alert_state_path: '%kernel.project_dir%/var/monitoring/alerts'
```

**Best for:** Development, small deployments, or when database is not available.

### Redis Storage

```yaml
symfony_open_system_monitor:
    storage:
        log_storage: redis
        alert_state_storage: redis
        redis:
            dsn: '%env(REDIS_URL)%'
            key_prefix: 'monitor:'
            ttl: 2592000  # 30 days in seconds
```

**Best for:** High-performance requirements, distributed systems.

### Mixed Storage

You can use different backends for logs and alert states:

```yaml
symfony_open_system_monitor:
    storage:
        log_storage: redis      # Fast writes
        alert_state_storage: database  # Persistent state
```

## Scheduler Configuration

```yaml
symfony_open_system_monitor:
    scheduler:
        lock_timeout: 3600        # Seconds before lock expires (default: 3600)
        max_execution_time: 300   # Max time for one run (default: 300)
```

**lock_timeout:** Prevents overlapping executions. If a run doesn't complete in this time, the lock expires.

**max_execution_time:** PHP execution time limit for the monitor:run command.

## Request-Based Monitoring

Execute rules based on HTTP request count instead of cron:

```yaml
symfony_open_system_monitor:
    request_based:
        enabled: true         # Enable request-based monitoring
        execute_every: 100    # Run checks every 100 requests
```

**Best for:** Shared hosting without cron, traffic-proportional monitoring.

See [Request-Based Monitoring](rate-limiting-and-request-based.md) for details.

## Status Page Configuration

```yaml
symfony_open_system_monitor:
    status_page:
        enabled: true
        path: '/monitoring/status'
        password: '%env(MONITOR_STATUS_PASSWORD)%'
```

**enabled:** Enable/disable the status page.

**path:** URL path for the status page.

**password:** Password protection (set via environment variable).

## Monitor Rules

### Rule Structure

```yaml
rules:
    - name: "Rule Name"           # Required: Human-readable name
      type: url|routing|entity    # Required: Monitor type
      config: { ... }             # Required: Type-specific config
      schedule: { ... }           # Required: When to run
      notifications: [ ... ]      # Required: Where to send alerts
```

### URL Monitor Type

```yaml
- name: "API Health Check"
  type: url
  config:
      url: "https://api.example.com/health"
      method: GET                    # GET, POST, PUT, DELETE, etc.
      headers:                       # Optional
          Authorization: "Bearer token"
          X-Custom-Header: "value"
      body: '{"key": "value"}'       # Optional, for POST/PUT
      expected_status: 200           # Expected HTTP status code
      timeout: 10                    # Timeout in seconds
      verify_ssl: true               # SSL certificate verification
      follow_redirects: true         # Follow HTTP redirects
      content_pattern: "OK"          # Optional: Regex to match in response
  schedule:
      cron: "*/5 * * * *"
  notifications:
      - channel: email
        config:
            to: '%env(MONITOR_EMAIL_TO)%'
```

**url:** Full URL to monitor (required).

**method:** HTTP method (default: GET).

**headers:** Custom HTTP headers.

**expected_status:** HTTP status code that indicates success (default: 200).

**timeout:** Request timeout in seconds (default: 10).

**content_pattern:** Optional regex pattern to validate response body.

### Routing Monitor Type

```yaml
- name: "Internal API Check"
  type: routing
  config:
      route: "api_health_check"      # Symfony route name
      parameters:                     # Optional route parameters
          id: 123
      method: GET                     # HTTP method
      expected_status: 200
  schedule:
      cron: "*/10 * * * *"
  notifications:
      - channel: email
```

**route:** Symfony route name (required).

**parameters:** Route parameters as key-value pairs.

**method:** HTTP method for the route.

### Entity Monitor Type

```yaml
- name: "New Orders Monitor"
  type: entity
  config:
      entity_class: "App\\Entity\\Order"
      field: "createdAt"
      conditions:
          - type: "count_new"
            time_period: "1 hour"
            operator: ">"
            threshold: 100
          - type: "average_value"
            field: "total"
            time_period: "1 hour"
            operator: "<"
            threshold: 50.00
  schedule:
      cron: "0 * * * *"
  notifications:
      - channel: email
```

**entity_class:** Fully qualified entity class name (required).

**field:** Datetime field for time-based filtering (required for time-based conditions).

**conditions:** Array of condition evaluators (see below).

## Condition Evaluators

### count_new

Count new records created in a time period:

```yaml
type: "count_new"
time_period: "1 hour"      # "X minutes|hours|days"
operator: ">"              # >, >=, <, <=, ==, !=
threshold: 100
```

### count_modified

Count modified records in a time period:

```yaml
type: "count_modified"
time_period: "30 minutes"
operator: ">="
threshold: 50
exclude_new: true          # Don't count newly created records
```

### percentage_change

Detect percentage change between periods:

```yaml
type: "percentage_change"
time_period: "1 hour"
compare_to_previous: true  # Compare to previous hour
operator: ">"
threshold: 50              # Alert if 50% increase
```

### average_value

Calculate average of a numeric field:

```yaml
type: "average_value"
field: "orderTotal"
time_period: "24 hours"
operator: "<"
threshold: 50.00
```

### distinct_count

Count distinct values:

```yaml
type: "distinct_count"
field: "userId"
time_period: "1 hour"
operator: ">"
threshold: 1000
```

### min_max_value

Alert when the minimum or maximum value of a field crosses a threshold:

```yaml
type: "min_max_value"
field: "amount"
aggregation: "max"         # "min" or "max"
time_period: "1 hour"
operator: ">"
threshold: 50000
date_field: "createdAt"   # optional, default: createdAt
```

### sum_value

Alert when the sum of a numeric field crosses a threshold:

```yaml
type: "sum_value"
field: "createdAt"
sum_field: "total"         # field to sum (default: same as field)
time_period: "24 hours"
operator: "<"
threshold: 10000
```

### exists

Alert when a record matching specific field values exists (or does not exist):

```yaml
type: "exists"
entity_class: "App\\Entity\\AdminUser"
conditions:
    status: "active"
should_exist: true         # true = alert if NOT found, false = alert if found
```

### custom_query

Execute custom DQL query:

```yaml
type: "custom_query"
dql: "SELECT COUNT(u) FROM App\\Entity\\User u WHERE u.status = :status"
parameters:
    status: "active"
operator: "<"
threshold: 10
```

## Schedule Configuration

```yaml
schedule:
    cron: "*/5 * * * *"              # Cron expression (required)
    remind_on_failure: true           # Send reminder if still failing
    remind_interval: 3600             # Seconds between reminders (default: 3600)
    notify_on_recovery: true          # Notify when issue is resolved
```

**cron:** Standard cron expression:
- `*/5 * * * *` - Every 5 minutes
- `0 * * * *` - Every hour
- `0 0 * * *` - Daily at midnight
- `0 9 * * 1` - Every Monday at 9 AM

**remind_on_failure:** Keep sending notifications while the issue persists.

**remind_interval:** Seconds between reminder notifications.

**notify_on_recovery:** Send notification when the monitor returns to OK status.

## Notification Channels

### Email

```yaml
notifications:
    - channel: email
      config:
          to: '%env(MONITOR_EMAIL_TO)%'
          subject: "Alert: {rule_name}"    # Optional
          from: '%env(MONITOR_EMAIL_FROM)%'      # Optional
```

**Requires:** Symfony Mailer configured.

### SMS (SMSAPI)

```yaml
notifications:
    - channel: sms
      config:
          to: '%env(MONITOR_SMS_TO)%'
          token: '%env(SMSAPI_TOKEN)%'
```

### Telegram

```yaml
notifications:
    - channel: telegram
      config:
          bot_token: '%env(TELEGRAM_BOT_TOKEN)%'
          chat_id: '%env(TELEGRAM_CHAT_ID)%'
```

### Slack

```yaml
notifications:
    - channel: slack
      config:
          webhook_url: '%env(SLACK_WEBHOOK_URL)%'
          channel: '#alerts'               # Optional
          username: 'Monitor Bot'          # Optional
```

### Webhook

Generic HTTP webhook:

```yaml
notifications:
    - channel: webhook
      config:
          url: 'https://example.com/webhook'
          method: POST
          headers:
              Authorization: 'Bearer token'
          payload_template: |
              {
                  "alert": "{rule_name}",
                  "status": "{status}",
                  "message": "{message}"
              }
```

### Discord

```yaml
notifications:
    - channel: discord
      config:
          webhook_url: '%env(DISCORD_WEBHOOK_URL)%'
          username: 'Monitor Bot'
```

## Notification Profiles

Instead of repeating channel configuration in every rule, you can define **named notification profiles** at the top level and reference them with `use: profile_name` inside rule notifications.

### Defining Profiles

```yaml
symfony_open_system_monitor:
    notification_profiles:
        admin_email:
            channel: email
            config:
                to: '%env(MONITOR_EMAIL_TO)%'
                from: '%env(MONITOR_EMAIL_FROM)%'

        oncall_sms:
            channel: sms
            config:
                to: '%env(ONCALL_PHONE)%'
                token: '%env(SMSAPI_TOKEN)%'

        team_slack:
            channel: slack
            config:
                webhook_url: '%env(SLACK_WEBHOOK_URL)%'
                channel: '#alerts'

        telegram_ops:
            channel: telegram
            config:
                bot_token: '%env(TELEGRAM_BOT_TOKEN)%'
                chat_id: '%env(TELEGRAM_CHAT_ID)%'
```

### Using Profiles in Rules

```yaml
rules:
    - name: "Website Uptime"
      type: url
      config:
          url: "https://example.com"
          expected_status: 200
      schedule:
          cron: "*/5 * * * *"
          notify_on_recovery: true
      notifications:
          - use: admin_email     # ← reference to a profile
          - use: oncall_sms
```

### Mixing Profiles and Inline Channels

You can freely mix `use:` profile references with inline `channel:` definitions in the same rule:

```yaml
notifications:
    - use: admin_email          # profile
    - use: team_slack           # profile
    - channel: webhook          # inline (one-off)
      config:
          url: '%env(PAGERDUTY_WEBHOOK)%'
```

**Rules:**
- `use:` and `channel:` are **mutually exclusive** in a single list entry.
- Each entry must have exactly one of `use:` or `channel:`.
- Profiles are validated and resolved at **container compile-time** — invalid profile references cause a clear error when the container is built, not at runtime.
- The `notification_profiles` section is **optional**; existing configurations using only inline `channel:` entries continue to work without any changes.

## Complete Example

```yaml
symfony_open_system_monitor:
    enable_database_rules: true
    
    storage:
        log_storage: database
        alert_state_storage: redis
        redis:
            dsn: '%env(REDIS_URL)%'
    
    scheduler:
        lock_timeout: 3600
        max_execution_time: 300
    
    status_page:
        enabled: true
        path: '/monitoring/status'
        password: '%env(MONITOR_STATUS_PASSWORD)%'
    
    notification_profiles:
        admin_email:
            channel: email
            config:
                to: '%env(MONITOR_EMAIL_TO)%'
        team_telegram:
            channel: telegram
            config:
                bot_token: '%env(TELEGRAM_BOT_TOKEN)%'
                chat_id: '%env(TELEGRAM_CHAT_ID)%'
        team_slack:
            channel: slack
            config:
                webhook_url: '%env(SLACK_WEBHOOK_URL)%'
    
    rules:
        - name: "Website Uptime"
          type: url
          config:
              url: "https://example.com"
              expected_status: 200
          schedule:
              cron: "*/5 * * * *"
              notify_on_recovery: true
          notifications:
              - use: admin_email
              - use: team_telegram
        
        - name: "New User Registrations"
          type: entity
          config:
              entity_class: "App\\Entity\\User"
              field: "createdAt"
              conditions:
                  - type: "count_new"
                    time_period: "1 hour"
                    operator: ">"
                    threshold: 100
          schedule:
              cron: "0 * * * *"
          notifications:
              - use: team_slack
```

## Environment Variables

Recommended `.env.local` setup:

```env
# Storage
DATABASE_URL="mysql://user:pass@localhost:3306/db"
REDIS_URL="redis://localhost:6379"

# Status Page
MONITOR_STATUS_PASSWORD=secure-password

# Email
MONITOR_EMAIL_TO=admin@example.com

# Telegram
TELEGRAM_BOT_TOKEN=your-bot-token
TELEGRAM_CHAT_ID=123456789

# Slack
SLACK_WEBHOOK_URL=https://hooks.slack.com/services/YOUR/WEBHOOK/URL

# SMS
SMSAPI_TOKEN=your-sms-api-token

# Discord
DISCORD_WEBHOOK_URL=https://discord.com/api/webhooks/YOUR/WEBHOOK
```

## Next Steps

- [Usage Examples](usage-examples.md) - Real-world monitoring scenarios
- [Extending the Bundle](extending.md) - Create custom components
