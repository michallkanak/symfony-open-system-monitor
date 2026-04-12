# Installation Guide

This guide will walk you through installing and setting up the Symfony Open System Monitor bundle.

## Requirements

- PHP 8.1 or higher
- Symfony 5.4, 6.4, or 7.x
- Composer

**Optional:**
- Doctrine ORM (if using database storage)
- Redis PHP extension (if using Redis storage)
- Symfony Mailer (for email notifications)

## Step 1: Install via Composer

```bash
composer require michallkanak/symfony-open-system-monitor
```

If not using Symfony Flex, manually register the bundle in `config/bundles.php`:

```php
return [
    // ...
    SymfonyOpenSystemMonitor\Bundle\SymfonyOpenSystemMonitorBundle::class => ['all' => true],
];
```

## Step 2: Choose Storage Backend

**Default:** Filesystem storage (works out of the box, no dependencies required)

### Option A: Filesystem Storage (Default)

**No additional installation required.** This is the default storage backend.

Logs and alert states are stored as JSON files in:
- `var/monitoring/logs/` - Monitoring logs
- `var/monitoring/alerts/` - Alert states

**Create directories:**

```bash
mkdir -p var/monitoring/logs var/monitoring/alerts
chmod -R 775 var/monitoring
```

**Optional configuration** (these are the defaults):

```yaml
symfony_open_system_monitor:
    storage:
        log_storage: filesystem
        alert_state_storage: filesystem
        filesystem:
            log_path: '%kernel.project_dir%/var/monitoring/logs'
            alert_state_path: '%kernel.project_dir%/var/monitoring/alerts'
```

### Option B: Database Storage

**Supports any database compatible with Doctrine ORM:**
- ✅ MySQL / MariaDB
- ✅ PostgreSQL
- ✅ SQLite
- ✅ SQL Server
- ✅ Oracle

**1. Install Doctrine (if not already installed):**

```bash
composer require symfony/orm-pack
```

**2. Configure database connection in `.env`:**

```env
# MySQL
DATABASE_URL="mysql://user:password@127.0.0.1:3306/dbname?serverVersion=8.0"

# PostgreSQL
DATABASE_URL="postgresql://user:password@127.0.0.1:5432/dbname?serverVersion=15&charset=utf8"

# SQLite
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"
```

**3. Create database (if it doesn't exist):**

```bash
php bin/console doctrine:database:create
```

**4. Generate and run migrations:**

The bundle provides Doctrine entities with ORM mapping. Use standard Symfony commands:

```bash
# Generate migration based on entities
php bin/console doctrine:migrations:diff

# Review the generated migration in migrations/ folder
# Then execute it:
php bin/console doctrine:migrations:migrate
```

This will create the following tables:
- `monitor_logs` - Stores monitoring execution history
- `monitor_alert_states` - Stores alert state for each monitoring rule

**Alternative: Quick Schema Update (Development Only)**

For quick development setup:

```bash
php bin/console doctrine:schema:update --force
```

⚠️ **Warning:** Schema update is not recommended for production. Always use migrations in production environments.

**5. Verify tables were created:**

```bash
php bin/console doctrine:query:sql "SHOW TABLES"
# PostgreSQL: SELECT tablename FROM pg_tables WHERE schemaname = 'public'
# SQLite: SELECT name FROM sqlite_master WHERE type='table'
```

**5. Update configuration:**

```yaml
symfony_open_system_monitor:
    storage:
        log_storage: database
        alert_state_storage: database
```

### Option C: Redis Storage

**Install Redis PHP extension:**

```bash
pecl install redis
```

Or via apt (Ubuntu/Debian):

```bash
sudo apt-get install php-redis
```

**Install Predis client:**

```bash
composer require predis/predis
```

**Configure Redis connection in `.env`:**

```env
REDIS_URL=redis://localhost:6379
```

**Configure storage:**

```yaml
symfony_open_system_monitor:
    storage:
        log_storage: redis
        alert_state_storage: redis
        redis:
            dsn: '%env(REDIS_URL)%'
            key_prefix: 'monitor:'
```

## Step 3: Configure Environment Variables

Add to `.env.local`:

```env
# Status page password
MONITOR_STATUS_PASSWORD=your-secret-password

# Email notifications
MONITOR_EMAIL_TO=admin@example.com

# Optional: Telegram
MONITOR_TELEGRAM_CHAT_ID=123456789

# Optional: SMS API
SMSAPI_TOKEN=your-sms-api-token
```

## Step 4: Create Monitoring Rules

Create `config/packages/symfony_open_system_monitor.yaml`:

```yaml
symfony_open_system_monitor:
    storage:
        log_storage: filesystem  # or: database, redis
        alert_state_storage: filesystem
    
    status_page:
        enabled: true
        path: '/monitoring/status'
        password: '%env(MONITOR_STATUS_PASSWORD)%'
    
    rules:
        - name: "Application Health Check"
          type: url
          config:
              url: "https://yourapp.com/health"
              expected_status: 200
          schedule:
              cron: "*/5 * * * *"
          notifications:
              - channel: email
                config:
                    to: '%env(MONITOR_EMAIL_TO)%'
```

## Step 5: Set Up Cron Job

Add to your crontab:

```bash
crontab -e
```

Add this line:

```bash
* * * * * cd /path/to/your/project && php bin/console monitor:run >> /dev/null 2>&1
```

Replace `/path/to/your/project` with your actual project path.

**Verify cron is running:**

```bash
# Wait a few minutes, then check logs
php bin/console monitor:run --verbose
```

## Step 6: Access Status Page (Optional)

Navigate to:

```
https://your-domain.com/monitoring/status
```

Enter the password from `MONITOR_STATUS_PASSWORD`.

## Troubleshooting

### Bundle not found

If you get "Bundle not found" error:

1. Clear cache: `php bin/console cache:clear`
2. Verify bundle is in `config/bundles.php`
3. Run `composer dump-autoload`

### Migrations fail

If you encounter migration issues:

**Standard approach:**
```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

**Quick fix for development:**
```bash
php bin/console doctrine:schema:update --force
```

If you get errors:
1. Ensure database connection is correct in `.env`
2. Create database: `php bin/console doctrine:database:create`
3. Check Doctrine Migrations is installed: `composer require doctrine/doctrine-migrations-bundle`
4. Verify bundle entities are mapped correctly

### Cron not running

1. Check crontab: `crontab -l`
2. Verify PHP path: `which php`
3. Test command manually: `cd /path && php bin/console monitor:run`
4. Check system logs: `/var/log/syslog` or `/var/log/cron`

### File permissions (Filesystem storage)

```bash
chmod -R 775 var/monitoring
chown -R www-data:www-data var/monitoring
```

## Next Steps

- [Configuration Reference](configuration.md) - Learn about all configuration options
- [Usage Examples](usage-examples.md) - See real-world monitoring examples
- [Extending the Bundle](extending.md) - Create custom monitor types and channels

## Upgrading

When upgrading to a new version:

```bash
composer update michallkanak/symfony-open-system-monitor
php bin/console cache:clear
php bin/console doctrine:migrations:migrate
```

Always check the [CHANGELOG](../CHANGELOG.md) for breaking changes.
