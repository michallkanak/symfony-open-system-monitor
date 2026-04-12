<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Template;

/**
 * Available template variables for notifications.
 */
class TemplateVariables
{
    // Core notification variables
    public const TITLE = 'title';
    public const MESSAGE = 'message';
    public const RULE_NAME = 'rule_name';
    public const STATUS = 'status';
    public const TIMESTAMP = 'timestamp';
    public const METADATA = 'metadata';

    // Status checks
    public const IS_SUCCESS = 'is_success';
    public const IS_FAILURE = 'is_failure';

    // Metadata shortcuts (dynamically added with 'meta_' prefix)
    // Example: {{ meta_response_time }}, {{ meta_status_code }}

    /**
     * Get all available variables with descriptions.
     */
    public static function getAll(): array
    {
        return [
            self::TITLE => 'Notification title',
            self::MESSAGE => 'Main notification message',
            self::RULE_NAME => 'Name of the monitoring rule',
            self::STATUS => 'Status: success, failure, warning, recovery',
            self::TIMESTAMP => 'Current timestamp (DateTime object)',
            self::METADATA => 'Associative array of metadata',
            self::IS_SUCCESS => 'Boolean: true if status is success',
            self::IS_FAILURE => 'Boolean: true if status is failure',
            'meta_*' => 'Individual metadata values (e.g., meta_response_time)',
        ];
    }

    /**
     * Get variables for documentation.
     */
    public static function getDocumentation(): string
    {
        $docs = "# Available Template Variables\n\n";

        foreach (self::getAll() as $var => $description) {
            $docs .= sprintf("- **%s**: %s\n", $var, $description);
        }

        $docs .= "\n## Usage Examples\n\n";
        $docs .= "```twig\n";
        $docs .= "{{ title }}\n";
        $docs .= "{{ message }}\n";
        $docs .= "{% if is_failure %}Alert!{% endif %}\n";
        $docs .= "Rule: {{ rule_name }}\n";
        $docs .= "Time: {{ timestamp|date('Y-m-d H:i:s') }}\n";
        $docs .= "Response: {{ meta_response_time }}ms\n";
        $docs .= "```\n";

        return $docs;
    }
}
