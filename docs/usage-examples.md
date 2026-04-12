# Usage Examples

Real-world examples of monitoring scenarios using Symfony Open System Monitor.

## Example 1: Website Uptime Monitoring

Monitor your website's availability every 5 minutes:

```yaml
symfony_open_system_monitor:
    rules:
        - name: "Main Website Uptime"
          type: url
          config:
              url: "https://yourwebsite.com"
              expected_status: 200
              timeout: 10
          schedule:
              cron: "*/5 * * * *"
              remind_on_failure: true
              remind_interval: 1800        # Remind every 30 minutes
              notify_on_recovery: true
          notifications:
              - channel: email
                config:
                    to: '%env(MONITOR_EMAIL_TO)%'
              - channel: telegram
                config:
                    bot_token: '%env(TELEGRAM_BOT_TOKEN)%'
                    chat_id: '%env(TELEGRAM_CHAT_ID)%'
```

## Example 2: API Health Checks with Authentication

Monitor an authenticated API endpoint:

```yaml
- name: "API Health Check"
  type: url
  config:
      url: "https://api.yourapp.com/v1/health"
      method: GET
      headers:
          Authorization: "Bearer %env(API_TOKEN)%"
          Accept: "application/json"
      expected_status: 200
      content_pattern: '"status":"healthy"'
      timeout: 5
  schedule:
      cron: "*/2 * * * *"              # Every 2 minutes
      notify_on_recovery: true
  notifications:
      - channel: slack
        config:
            webhook_url: '%env(SLACK_WEBHOOK_URL)%'
            channel: '#alerts'
```

## Example 3: Database Activity Monitoring

Monitor new user registrations:

```yaml
- name: "High User Registration Alert"
  type: entity
  config:
      entity_class: "App\\Entity\\User"
      field: "createdAt"
      conditions:
          - type: "count_new"
            time_period: "1 hour"
            operator: ">"
            threshold: 100           # Alert if > 100 new users/hour
  schedule:
      cron: "0 * * * *"              # Every hour
  notifications:
      - channel: email
        config:
            to: '%env(ADMIN_EMAIL)%'
            subject: 'High Registration Volume Detected'

- name: "Low User Registration Warning"
  type: entity
  config:
      entity_class: "App\\Entity\\User"
      field: "createdAt"
      conditions:
          - type: "count_new"
            time_period: "24 hours"
            operator: "<"
            threshold: 10            # Warn if < 10 users/day
  schedule:
      cron: "0 9 * * *"              # Daily at 9 AM
  notifications:
      - channel: email
        config:
            to: '%env(ADMIN_EMAIL)%'
```

## Example 4: E-Commerce Order Monitoring

Track order patterns and anomalies:

```yaml
- name: "Order Volume Spike Detection"
  type: entity
  config:
      entity_class: "App\\Entity\\Order"
      field: "createdAt"
      conditions:
          - type: "percentage_change"
            time_period: "1 hour"
            compare_to_previous: true
            operator: ">"
            threshold: 200          # Alert on 200% increase
  schedule:
      cron: "0 * * * *"
  notifications:
      - channel: slack
        config:
            webhook_url: '%env(SLACK_WEBHOOK_URL)%'

- name: "Average Order Value Drop"
  type: entity
  config:
      entity_class: "App\\Entity\\Order"
      field: "createdAt"
      conditions:
          - type: "average_value"
            field: "total"
            time_period: "24 hours"
            operator: "<"
            threshold: 50.00
  schedule:
      cron: "0 10 * * *"            # Daily at 10 AM
  notifications:
      - channel: email
        config:
            to: '%env(SALES_TEAM_EMAIL)%'
```

## Example 5: Internal Route Monitoring

Monitor critical internal API endpoints:

```yaml
- name: "Internal Admin API"
  type: routing
  config:
      route: "api_admin_status"
      parameters:
          version: "v1"
      expected_status: 200
  schedule:
      cron: "*/10 * * * *"
  notifications:
      - channel: webhook
        config:
            url: '%env(INTERNAL_WEBHOOK_URL)%'
            method: POST
```

## Example 6: Complex Multi-Condition Monitoring

Monitor multiple conditions on the same entity:

```yaml
- name: "Payment Processing Health"
  type: entity
  config:
      entity_class: "App\\Entity\\Payment"
      field: "createdAt"
      conditions:
          # Alert if too many payments
          - type: "count_new"
            time_period: "5 minutes"
            operator: ">"
            threshold: 500
          
          # Alert if average payment is suspiciously low
          - type: "average_value"
            field: "amount"
            time_period: "1 hour"
            operator: "<"
            threshold: 5.00
          
          # Alert if too many unique users (possible fraud)
          - type: "distinct_count"
            field: "userId"
            time_period: "10 minutes"
            operator: ">"
            threshold: 100
  schedule:
      cron: "*/5 * * * *"
  notifications:
      - channel: email
        config:
            to: '%env(FRAUD_TEAM_EMAIL)%'
      - channel: sms
        config:
            to: '%env(FRAUD_TEAM_PHONE)%'
            token: '%env(SMSAPI_TOKEN)%'
```

## Example 7: Performance Monitoring

Monitor API response times using custom query:

```yaml
- name: "Slow API Queries"
  type: entity
  config:
      entity_class: "App\\Entity\\ApiLog"
      field: "createdAt"
      conditions:
          - type: "custom_query"
            dql: >
                SELECT AVG(l.responseTime) 
                FROM App\Entity\ApiLog l 
                WHERE l.createdAt > :since
            parameters:
                since: "-15 minutes"
            operator: ">"
            threshold: 2000         # Alert if avg > 2000ms
  schedule:
      cron: "*/15 * * * *"
  notifications:
      - channel: slack
        config:
            webhook_url: '%env(SLACK_WEBHOOK_URL)%'
```

## Example 8: Named Notification Profiles

Define channels once and reuse them across all rules:

```yaml
symfony_open_system_monitor:
    notification_profiles:
        admin_email:
            channel: email
            config:
                to: '%env(MONITOR_EMAIL_TO)%'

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

    rules:
        - name: "Website Uptime"
          type: url
          config:
              url: "https://yourwebsite.com"
              expected_status: 200
          schedule:
              cron: "*/5 * * * *"
              notify_on_recovery: true
          notifications:
              - use: admin_email     # no repetition
              - use: oncall_sms

        - name: "API Health Check"
          type: url
          config:
              url: "https://api.yourapp.com/health"
              expected_status: 200
          schedule:
              cron: "*/2 * * * *"
          notifications:
              - use: team_slack      # same profiles, no duplication
              - use: admin_email
              - channel: webhook     # one-off inline for this rule only
                config:
                    url: '%env(PAGERDUTY_WEBHOOK)%'
```

## Example 9: Multi-Channel Alerting Strategy

Different channels for different severity:

```yaml
- name: "Critical Service Down"
  type: url
  config:
      url: "https://critical-service.com/health"
      expected_status: 200
  schedule:
      cron: "* * * * *"              # Every minute
      remind_on_failure: true
      remind_interval: 300           # Remind every 5 minutes
      notify_on_recovery: true
  notifications:
      # Immediate SMS for critical issues
      - channel: sms
        config:
            to: '%env(ONCALL_PHONE)%'
            token: '%env(SMSAPI_TOKEN)%'
      
      # Email to team
      - channel: email
        config:
            to: '%env(TEAM_EMAIL)%'
      
      # Slack notification
      - channel: slack
        config:
            webhook_url: '%env(SLACK_WEBHOOK_URL)%'
            channel: '#critical-alerts'
      
      # Generic webhook for PagerDuty, etc.
      - channel: webhook
        config:
            url: '%env(PAGERDUTY_WEBHOOK)%'
```

## Example 10: Business Hours vs After Hours

Different monitoring frequencies:

```yaml
# Business hours - frequent checks
- name: "Customer Portal (Business Hours)"
  type: url
  config:
      url: "https://portal.example.com"
      expected_status: 200
  schedule:
      cron: "*/2 * * * 1-5"          # Every 2 min, Mon-Fri
  notifications:
      - channel: slack

# After hours - less frequent
- name: "Customer Portal (After Hours)"
  type: url
  config:
      url: "https://portal.example.com"
      expected_status: 200
  schedule:
      cron: "*/15 * * * 0,6"         # Every 15 min on weekends
  notifications:
      - channel: email
```

## Example 11: Temperature/Sensor Monitoring

Monitor sensor data within acceptable ranges:

```yaml
- name: "Server Room Temperature Alert"
  type: entity
  config:
      entity_class: "App\\Entity\\SensorReading"
      field: "timestamp"
      conditions:
          - type: "min_max_value"
            field: "temperature"
            aggregation: "max"
            time_period: "5 minutes"
            operator: ">"
            threshold: 25
          - type: "min_max_value"
            field: "temperature"
            aggregation: "min"
            time_period: "5 minutes"
            operator: "<"
            threshold: 18
  schedule:
      cron: "*/5 * * * *"
  notifications:
      - channel: telegram
        config:
            bot_token: '%env(TELEGRAM_BOT_TOKEN)%'
            chat_id: '%env(TELEGRAM_CHAT_ID)%'
      - channel: email
        config:
            to: '%env(ADMIN_EMAIL)%'
```

## Example 12: Content Validation

Ensure website content is correct:

```yaml
- name: "Homepage Content Check"
  type: url
  config:
      url: "https://yourwebsite.com"
      expected_status: 200
      content_pattern: "Welcome to Our Site"  # Must contain this text
  schedule:
      cron: "0 */4 * * *"            # Every 4 hours
  notifications:
      - channel: email
```

## Example 13: Failed Login Attempts

Monitor security events:

```yaml
- name: "Failed Login Spike"
  type: entity
  config:
      entity_class: "App\\Entity\\LoginAttempt"
      field: "attemptedAt"
      conditions:
          - type: "count_new"
            time_period: "5 minutes"
            operator: ">"
            threshold: 50            # > 50 failed attempts in 5 min
  schedule:
      cron: "*/5 * * * *"
  notifications:
      - channel: email
        config:
            to: '%env(SECURITY_TEAM_EMAIL)%'
      - channel: slack
        config:
            webhook_url: '%env(SECURITY_SLACK_WEBHOOK)%'
```

## Testing Your Configuration

Run monitoring manually to test:

```bash
# Test all rules manually
php bin/console monitor:run --verbose

# Clean up old logs
php bin/console monitor:logs:cleanup --days=30
```

## Best Practices

1. **Start Simple**: Begin with basic URL monitoring before adding complex rules
2. **Use Notification Profiles**: Define `notification_profiles` to avoid repeating channel config across rules
3. **Use Environment Variables**: Never hardcode sensitive data
4. **Appropriate Frequencies**: Don't over-monitor (respect rate limits)
5. **Test Notifications**: Verify each channel works before relying on it
6. **Monitor the Monitor**: Set up a meta-monitor to check if monitoring is running
7. **Document Rules**: Use clear, descriptive rule names
8. **Review Regularly**: Audit rules quarterly to remove outdated ones

## Next Steps

- [Configuration Reference](configuration.md) - Full config options
- [Extending the Bundle](extending.md) - Create custom components
- [API Reference](api-reference.md) - Developer documentation
