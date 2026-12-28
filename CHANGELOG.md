# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## BETA [0.1.2] - 2026-12-28

### Changed

- Add a Symfony 8.x check on PHP 8.5.
- Update development checks to PHPUnit 11.5/12.5, PHPStan 2.4 and PHP-CS-Fixer 3.95.
- Test Redis storage with Predis 3.8.
- Declare Symfony HttpClient as a runtime dependency for URL checks and HTTP notifications.
- Remove PHP 8.5 reflection deprecations in alert-state storage.

## BETA [0.1.1] - 2026-08-02

### Added

- Support and CI coverage for Symfony 8.x on PHP 8.4+
- PHPStan 2.x support

## BETA [0.1.0] - 2026-04-12

### Added

- **Monitor Types**
  - URL monitoring with HTTP client
  - Routing monitoring for internal Symfony routes
  - Entity monitoring with Doctrine (flexible condition system)
- **Notification Channels**
  - Email via Symfony Mailer (HTML + text)
  - Telegram Bot API integration
  - Slack webhook integration
  - Discord webhook integration
  - Generic webhook with custom payloads
  - SMS via SMSAPI

- **Storage Backends**
  - Filesystem (JSON files)
  - Database (Doctrine ORM)
  - Redis (with TTL and sorted sets)

- **Condition Evaluators**
  - `count_new` - Count new records in time period
  - `count_modified` - Count modified records
  - `average_value` - Calculate field averages
  - `distinct_count` - Count unique values
  - `percentage_change` - Anomaly detection via percentage comparison

- **Features**
  - Cron-based scheduling with configurable frequencies
  - Smart alerting (deduplication, recovery notifications, reminders)
  - Status page UI with password protection
  - Multi-version Symfony support (6.4, 7.x)
  - Comprehensive documentation
  - Unit tests
  - Laravel adapter guide

- **Internationalization (i18n)**
  - Status page translations: English, Polish, German, Spanish, French
  - Human-readable schedule display with translations (e.g., "Every minute", "Daily at 08:00")
- **Availability Tracking**
  - Availability percentage displayed on status page (color-coded badge)
  - Cached availability stats in AlertState for optimal performance
  - `LogStorageInterface::getAvailabilityStats()` for optimized counting

- **Status Page Improvements**
  - Overdue monitor highlighting (yellow background when check is overdue)
  - Auto-refresh with configurable intervals (10s, 30s, 60s, 5min)
  - Footer with author attribution and license link

- **Request-Based Monitoring**
  - Execute rules every N HTTP requests instead of cron
  - Configuration: `request_based.enabled` and `request_based.execute_every`

- **Commands**
  - `monitor:run` - Execute monitoring rules with verbose mode
  - `monitor:logs:cleanup` - Clean up old monitoring logs
    - `--days=N` option (default: 30)
    - `--dry-run` option for preview

### Documentation

- Installation guide
- Configuration reference
- Usage examples
- Extending guide for custom components
- Quick start guide
