# Notification Template Variables

Complete reference for all variables available in notification templates.

## Core Variables

### Basic Information

| Variable | Type | Description | Example |
|----------|------|-------------|---------|
| `title` | string | Notification title | "Monitor Alert: API Health" |
| `message` | string | Main notification message | "API endpoint is unreachable" |
| `rule_name` | string | Name of the monitoring rule | "api_health_check" |
| `status` | string | Current status | "success", "failure", "warning", "recovery" |
| `timestamp` | DateTime | Current timestamp | DateTime object |

### Status Flags

| Variable | Type | Description |
|----------|------|-------------|
| `is_success` | boolean | True if status is "success" |
| `is_failure` | boolean | True if status is "failure" |

### Metadata

| Variable | Type | Description |
|----------|------|-------------|
| `metadata` | array | Associative array of additional data |
| `meta_*` | mixed | Individual metadata values (see below) |

## Metadata Variables

Metadata is automatically unpacked to individual variables with `meta_` prefix:

```twig
{% if meta_response_time %}
  Response time: {{ meta_response_time }}ms
{% endif %}
```

### Common Metadata Fields

#### URL Monitor
- `meta_response_time` - HTTP response time in ms
- `meta_status_code` - HTTP status code (200, 404, etc.)
- `meta_url` - Monitored URL

#### Entity Monitor
- `meta_count` - Number of records
- `meta_threshold` - Configured threshold
- `meta_actual_value` - Actual measured value
- `meta_expected_value` - Expected value

#### Routing Monitor
- `meta_route` - Route name
- `meta_exists` - Whether route exists

## Template Examples

### Email Template

```twig
<!DOCTYPE html>
<html>
<body>
    <h1>{{ title }}</h1>
    
    {% if is_failure %}
        <div style="color: red;">
            ⚠️ ALERT: {{ message }}
        </div>
    {% elseif status == 'recovery' %}
        <div style="color: green;">
            ✅ RECOVERED: {{ message }}
        </div>
    {% else %}
        <div>{{ message }}</div>
    {% endif %}
    
    <p><strong>Rule:</strong> {{ rule_name }}</p>
    <p><strong>Time:</strong> {{ timestamp|date('Y-m-d H:i:s') }}</p>
    
    {% if metadata is not empty %}
        <h3>Details:</h3>
        <ul>
        {% for key, value in metadata %}
            <li><strong>{{ key }}:</strong> {{ value }}</li>
        {% endfor %}
        </ul>
    {% endif %}
</body>
</html>
```

### Slack Template

```twig
{
    "text": "{{ title }}",
    "attachments": [{
        "color": "{% if is_failure %}danger{% elseif status == 'recovery' %}good{% else %}warning{% endif %}",
        "fields": [
            {
                "title": "Status",
                "value": "{{ status|upper }}",
                "short": true
            },
            {
                "title": "Rule",
                "value": "{{ rule_name }}",
                "short": true
            }
            {% if meta_response_time %},
            {
                "title": "Response Time",
                "value": "{{ meta_response_time }}ms",
                "short": true
            }
            {% endif %}
        ],
        "text": "{{ message }}"
    }]
}
```

### Telegram Template

```twig
{% if is_failure %}🔴{% elseif status == 'recovery' %}✅{% else %}ℹ️{% endif %} *{{ title }}*

{{ message }}

📋 *Rule:* `{{ rule_name }}`
🕒 *Time:* {{ timestamp|date('Y-m-d H:i:s') }}

{% if meta_response_time %}
⏱️ *Response Time:* {{ meta_response_time }}ms
{% endif %}

{% if meta_status_code %}
📊 *Status Code:* {{ meta_status_code }}
{% endif %}
```

### Discord Template

```twig
{
    "embeds": [{
        "title": "{{ title }}",
        "description": "{{ message }}",
        "color": {% if is_failure %}15158332{% elseif status == 'recovery' %}3066993{% else %}16776960{% endif %},
        "fields": [
            {
                "name": "Rule",
                "value": "`{{ rule_name }}`"
            },
            {
                "name": "Status",
                "value": "{{ status|upper }}",
                "inline": true
            },
            {
                "name": "Time",
                "value": "{{ timestamp|date('Y-m-d H:i:s') }}",
                "inline": true
            }
        ],
        "timestamp": "{{ timestamp|date('c') }}"
    }]
}
```

### SMS Template

```twig
[{{ status|upper }}] {{ title }}: {{ message|slice(0, 160) }}
```

## Advanced Usage

### Conditional Content

```twig
{% if meta_failure_count %}
    This is failure #{{ meta_failure_count }}
{% endif %}

{% if meta_last_success %}
    Last success: {{ meta_last_success }}
{% endif %}
```

### Loops and Formatting

```twig
{% for key, value in metadata %}
    {% if key starts with 'error_' %}
        <div class="error">{{ key }}: {{ value }}</div>
    {% endif %}
{% endfor %}
```

### Date Formatting

```twig
{# Different date formats #}
{{ timestamp|date('Y-m-d H:i:s') }}
{{ timestamp|date('l, F j, Y') }}
{{ timestamp|date('c') }} {# ISO 8601 #}
```

### Value Formatting

```twig
{# Format numbers #}
{{ meta_response_time|number_format(2) }}ms

{# Format with thousands separator #}
{{ meta_count|number_format(0, '.', ',') }}

{# Truncate long text #}
{{ message|slice(0, 160) }}{% if message|length > 160 %}...{% endif %}
```

## Template Customization

### Status Page Templates

The status page uses Twig templates that can be overridden using Symfony's standard bundle override mechanism:

```
templates/bundles/SymfonyOpenSystemMonitorBundle/status/
├── index.html.twig
└── login.html.twig
```

Copy from `vendor/michallkanak/symfony-open-system-monitor/templates/status/` and modify.

### Notification Templates

All notification channels use Twig templates that can be overridden using Symfony's standard bundle override mechanism:

```
templates/bundles/SymfonyOpenSystemMonitorBundle/notifications/
├── email.html.twig      # HTML email template
├── email.txt.twig       # Plain text email template
├── telegram.twig        # Telegram message (Markdown)
├── slack.json.twig      # Slack webhook payload (JSON)
├── discord.json.twig    # Discord webhook payload (JSON)
├── webhook.json.twig    # Generic webhook payload (JSON)
└── sms.twig             # SMS message (plain text)
```

**To customize templates:**

1. Create the override directory structure in your project
2. Copy the template from `vendor/michallkanak/symfony-open-system-monitor/templates/notifications/`
3. Modify as needed
4. Clear cache: `php bin/console cache:clear`

**Example: Custom Email Template**

```bash
mkdir -p templates/bundles/SymfonyOpenSystemMonitorBundle/notifications
cp vendor/michallkanak/symfony-open-system-monitor/templates/notifications/email.html.twig \
   templates/bundles/SymfonyOpenSystemMonitorBundle/notifications/
```

Edit the copied file and your changes will be applied automatically.

## Testing Templates

```php
use SymfonyOpenSystemMonitor\Template\NotificationTemplateEngine;
use SymfonyOpenSystemMonitor\Core\Notification\Notification;

$engine = new NotificationTemplateEngine(
    __DIR__ . '/templates/notifications',
    [__DIR__ . '/templates/custom']
);

$notification = new Notification(
    title: 'Test Alert',
    message: 'This is a test',
    ruleName: 'test_rule',
    status: 'failure',
    metadata: ['response_time' => 500]
);

$rendered = $engine->render($notification, 'email');
echo $rendered;
```

## Best Practices

1. **Keep templates simple** - Complex logic belongs in the application
2. **Use status flags** - `is_failure`, `is_success` instead of string comparison
3. **Check variable existence** - Always use `{% if variable %}` before accessing
4. **Format dates consistently** - Use same format across all templates
5. **Escape user content** - Twig auto-escapes by default, but be aware
6. **Test all channels** - Each channel may render differently

## Color Codes

### Slack Attachments
- `danger` - Red (failure)
- `warning` - Yellow (warning)
- `good` - Green (success/recovery)
- `#36a64f` - Custom hex color

### Discord Embeds (Decimal)
- `15158332` - Red (#dc3545)
- `16776960` - Yellow (#ffc107)
- `3066993` - Green (#28a745)
- `3447003` - Blue (#007bff)

### Telegram
Use emoji for visual indicators:
- 🔴 Failure
- ⚠️ Warning
- ✅ Success/Recovery
- ℹ️ Info

## Troubleshooting

**Template not found:**
- Check template path configuration
- Verify file name matches channel name (e.g., `email.twig`)
- Ensure `.twig` extension

**Variables not displaying:**
- Check variable name spelling
- Verify metadata is set in notification
- Use `{{ dump(metadata) }}` for debugging (remove in production)

**Escaping issues:**
- Use `|raw` filter for HTML: `{{ html_content|raw }}`
- For JSON: Content is not auto-escaped

**Date errors:**
- Ensure `timestamp` is DateTime object
- Use try-catch in template: `{% if timestamp %}{{ timestamp|date('Y-m-d') }}{% endif %}`
