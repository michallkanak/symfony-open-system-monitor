# Symfony Open System Monitor

[![Tests](https://github.com/michallkanak/symfony-open-system-monitor/actions/workflows/tests.yml/badge.svg)](https://github.com/michallkanak/symfony-open-system-monitor/actions/workflows/tests.yml)
[![PHPStan](https://img.shields.io/badge/PHPStan-level%208-brightgreen.svg)](https://phpstan.org/)
[![Code Style](https://img.shields.io/badge/code%20style-PHP--CS--Fixer-orange.svg)](https://cs.symfony.com/)
[![Packagist Version](https://img.shields.io/packagist/v/michallkanak/symfony-open-system-monitor.svg)](https://packagist.org/packages/michallkanak/symfony-open-system-monitor)
[![Symfony Version](https://img.shields.io/badge/Symfony-6.4%20%7C%207.x%20%7C%208.x-blue.svg)](https://symfony.com/)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-purple.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-Custom-blue.svg)](LICENSE)

_A flexible, extensible monitoring bundle for Symfony applications. Monitor URLs, routes, database entities, and custom metrics with configurable rules and multi-channel notifications._

Symfony Open System Monitor is a tool that **watches over your website or application around the clock** and instantly alerts you the moment something goes wrong — whether it's a page that stopped loading, a service that went down, or an unusual spike in errors or orders.

> **It goes far beyond simple URL checks.** Unlike basic uptime monitors, this tool can look _inside_ your system — monitoring database records, business processes, background services, and specific application behaviors. If payments stop being processed, invoices stop being sent, or a queue starts backing up, you'll know immediately — not hours later.

### What Does It Do for You?

| Problem                                            | How This Tool Helps                                                  |
| -------------------------------------------------- | -------------------------------------------------------------------- |
| Your website goes down at night                    | You get an instant alert via email, SMS, Telegram, or Slack          |
| A critical page returns an error                   | Automatic notification before customers notice                       |
| Orders stop being placed (but the site looks fine) | Monitor your database — alert when no new orders arrive in X minutes |
| Payment processing silently fails                  | Detect failed payment records and notify your team immediately       |
| Emails or invoices stop being sent                 | Track queue activity and catch issues before they pile up            |
| A background job (cron) stops running              | Detect missing activity and alert before data gets stale             |
| Inventory or stock data stops updating             | Monitor specific fields or record counts in your database            |
| You want a status overview                         | A secure, real-time dashboard shows everything at a glance           |

> 💬 **Got questions or need help getting started?**
> Reach out — we're happy to discuss your needs, provide a custom setup, or simply answer any questions.
> **Contact: [kanakmichal[at]gmail.com](mailto:kanakmichal@gmail.com)**

---

## Status Dashboard

_Compact table view with expandable activity logs:_

Light mode:
![Light mode](docs/images/lightmode.png)

Dark mode:
![Dark mode](docs/images/darkmode.png)

## Features

- 🔍 **Multiple Monitor Types**: URL, routing, entity monitoring, custom query and extensible
- 📊 **Flexible Storage**: Database, filesystem, or Redis for logs and alert states
- 📧 **Multi-Channel Notifications**: Email, SMS, Telegram, Slack, Discord, webhooks, and extensible
- 🔔 **Notification Profiles**: Define channels once and reuse them across rules — no repetition
- ⏰ **Cron-Based Scheduling**: Single cron entry with built-in frequency management
- ⏰ **Request-Based Scheduling**: Execute monitoring every X requests
- 🔧 **Highly Extensible**: Interface-based design for custom monitor types, conditions, and channels
- 📈 **Status Dashboard**: Optional password-protected monitoring overview
- 🎯 **Smart Alerting**: Prevent duplicate notifications, recovery alerts, and reminders
- 🚀 **Framework Support**: Symfony 6.4, 7.x and 8.x

## Compatibility

| Symfony | PHP |
|---------|-----|
| 6.4 | 8.2+ |
| 7.x | 8.2+ |
| 8.x | 8.4+ |

Use the latest patch of the Symfony branch your application runs. CI checks Symfony 6.4 and 7.x on PHP 8.2 and Symfony 8.x on PHP 8.4 and 8.5.

## Quick Start

### Installation

```bash
composer require michallkanak/symfony-open-system-monitor
```

The bundle will be automatically registered via Symfony Flex.

### Basic Configuration

Create `config/packages/symfony_open_system_monitor.yaml`:

```yaml
symfony_open_system_monitor:
  storage:
    log_storage: database
    alert_state_storage: database

  status_page:
    enabled: true
    password: "%env(MONITOR_STATUS_PASSWORD)%"

  # Define notification profiles once — reuse across all rules
  notification_profiles:
    admin_email:
      channel: email
      config:
        to: "%env(MONITOR_EMAIL_TO)%"

  rules:
    - name: "Website Health Check"
      type: url
      config:
        url: "https://example.com/health"
        expected_status: 200
      schedule:
        cron: "*/5 * * * *"
      notifications:
        - use: admin_email # ← profile reference (or use inline: channel: email)
```

### Environment Variables

Copy keys from `.env.example` to `.env.local` and configure:

```env
# .env.local
MONITOR_STATUS_PASSWORD=your-secret-password-change-it
MONITOR_EMAIL_TO=admin@example.com
```

See [`.env.example`](.env.example) for all available options (Telegram, Slack, Discord, SMS, webhooks).

### Cron Setup

```bash
* * * * * php /path/to/project/bin/console monitor:run >> /dev/null 2>&1
```

### Database Migration (Database Storage Only)

```bash
php bin/console doctrine:migrations:migrate
```

### Access Status Page

Navigate to: `https://your-domain.com/monitoring/status`

### Maintenance

#### Log Cleanup

Clean up old monitoring logs to prevent database/storage growth:

```bash
# Delete logs older than 30 days (default)
php bin/console monitor:logs:cleanup

# Delete logs older than 7 days
php bin/console monitor:logs:cleanup --days=7

# Preview what would be deleted (dry-run)
php bin/console monitor:logs:cleanup --dry-run
```

**Recommended**: Add to cron for automatic cleanup:

```bash
0 2 * * * php /path/to/project/bin/console monitor:logs:cleanup --days=30
```

#### Availability Statistics

Availability percentages are cached in `AlertState` and updated incrementally with each check run. This ensures optimal performance on the status page without recalculating stats on every request.

## Documentation

- [Installation Guide](docs/installation.md)
- [Configuration Reference](docs/configuration.md)
- [Usage Examples](docs/usage-examples.md)
- [Extending the Bundle](docs/extending.md)
- [Rate Limiting & Request-Based Monitoring](docs/rate-limiting-and-request-based.md)
- [Notification Template Variables](docs/template-variables.md)
- [API Reference](docs/api-reference.md)

## Translations

The status dashboard supports multiple languages out of the box:

| Language | Code | File               |
| -------- | ---- | ------------------ |
| English  | `en` | `messages.en.yaml` |
| Polish   | `pl` | `messages.pl.yaml` |
| German   | `de` | `messages.de.yaml` |
| Spanish  | `es` | `messages.es.yaml` |
| French   | `fr` | `messages.fr.yaml` |
| Italian  | `it` | `messages.it.yaml` |
| Czech    | `cs` | `messages.cs.yaml` |
| Slovak   | `sk` | `messages.sk.yaml` |

Configure in `config/packages/translation.yaml`:

```yaml
framework:
  default_locale: en # or pl, de, es, fr, it, cs, sk
```

## Monitor Types

### URL Monitoring

```yaml
type: url
config:
  url: "https://api.example.com/status"
  method: GET
  expected_status: 200
  timeout: 10
```

### Entity Monitoring

```yaml
type: entity
config:
  entity_class: "App\\Entity\\Order"
  field: "createdAt"
  conditions:
    - type: "count_new"
      time_period: "1 hour"
      operator: ">"
      threshold: 100
```

Available condition types: `count_new`, `count_modified`, `avg_value`, `sum_value`, `min_max_value`, `distinct_count`, `exists`, `percentage_change`, `custom_query`.

### Routing Monitoring

```yaml
type: routing
config:
  route: "app_api_health"
  expected_status: 200
```

### Custom Query Monitoring

```yaml
type: entity
config:
  entity_class: "App\\Entity\\Order"
  conditions:
    - type: "custom_query"
      dql: "SELECT COUNT(o) FROM App\\Entity\\Order o WHERE o.status = :status"
      parameters:
        status: "failed"
      operator: ">"
      threshold: 0
      description: "Failed orders exist"
```

### Schedule & Alerting Options

Per-rule options for smart alerting:

```yaml
schedule:
  cron: "*/5 * * * *"
  notify_on_recovery: true # alert when service recovers
  remind_on_failure: true # repeat alert while still failing
  remind_interval: 3600 # reminder repeat interval in seconds (default: 3600)
```

## Notification Channels

- **Email** - Symfony Mailer
- **SMS** - SMSAPI integration
- **Telegram** - Bot API
- **Slack** - Webhooks
- **Webhook** - Generic HTTP POST
- **Discord** - Webhooks

## Storage Options

- **Database** - Doctrine ORM (MySQL, PostgreSQL, SQLite, etc.)
- **Filesystem** - JSON files (default, zero dependencies)
- **Redis** - High-performance via Predis. Install it with `composer require 'predis/predis:^3.8.2'`.
- **Custom** - Implement `LogStorageInterface` / `AlertStateStorageInterface` and register as a service

## Advanced Configuration

### Request-Based Monitoring

Alternative to cron — runs checks every X HTTP requests via the `kernel.terminate` event:

```yaml
symfony_open_system_monitor:
  request_based:
    enabled: true
    execute_every: 100
```

### Notification Rate Limiting

Limit notifications per channel per hour to prevent alert spam:

```yaml
symfony_open_system_monitor:
  rate_limits:
    email: 50
    sms: 10
    telegram: 100
    slack: 100
    discord: 100
    webhook: 100
```

### Custom Notification Templates

Override built-in Twig templates with your own:

```yaml
symfony_open_system_monitor:
  template_paths:
    - "%kernel.project_dir%/templates/monitoring"
```

### Scheduler Tuning

```yaml
symfony_open_system_monitor:
  scheduler:
    lock_timeout: 3600 # max seconds a lock is held (default: 3600)
    max_execution_time: 300 # max seconds per monitor run (default: 300)
```

### Database-Stored Rules

Enable rules defined in the database in addition to YAML config:

```yaml
symfony_open_system_monitor:
  enable_database_rules: true
```

### Custom Status Page Path

```yaml
symfony_open_system_monitor:
  status_page:
    enabled: true
    path: "/admin/monitor" # default: /monitoring/status
    password: "%env(MONITOR_STATUS_PASSWORD)%"
```

## License

**Free for personal projects and small companies (<100 employees)** with attribution.

**Commercial license required** for organizations with 100+ employees.

See [LICENSE](LICENSE) for details. Contact: kanakmichal[at]gmail.com

## Author

**Michał Kanak** - [GitHub](https://github.com/michallkanak)
kanakmichal[at]gmail.com

## Development

Install the development dependencies and run the checks from the repository root.

```bash
composer update
composer test
composer phpstan
composer cs-check
```

Composer selects PHPUnit 11.5 on PHP 8.2 and PHPUnit 12.5 on newer PHP versions.

## Contributing

Contributions are welcome! Please read the contributing guidelines before submitting PRs.

## Support

- [Documentation](docs/)
- [Issue Tracker](https://github.com/michallkanak/symfony-open-system-monitor/issues)
