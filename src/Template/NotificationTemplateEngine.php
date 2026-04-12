<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Template;

use SymfonyOpenSystemMonitor\Core\Notification\Notification;
use Twig\Environment;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;

/**
 * Template engine for rendering notification messages.
 */
class NotificationTemplateEngine
{
    private Environment $twig;
    private array $customTemplatePaths = [];

    public function __construct(
        string $defaultTemplatePath,
        array $customTemplatePaths = []
    ) {
        $this->customTemplatePaths = $customTemplatePaths;
        $this->initializeTwig($defaultTemplatePath);
    }

    private function initializeTwig(string $defaultTemplatePath): void
    {
        $loaders = [];

        // Add custom template paths first (higher priority)
        foreach ($this->customTemplatePaths as $path) {
            if (is_dir($path)) {
                $loaders[] = new FilesystemLoader($path);
            }
        }

        // Add default template path
        $loaders[] = new FilesystemLoader($defaultTemplatePath);

        $loader = count($loaders) > 1 ? new ChainLoader($loaders) : $loaders[0];

        $this->twig = new Environment($loader, [
            'cache' => false, // Disable cache in development, enable in production
            'autoescape' => false, // We handle escaping per channel
        ]);
    }

    /**
     * Render notification template for specific channel.
     */
    public function render(Notification $notification, string $channel, array $additionalVariables = []): string
    {
        $templateName = $this->getTemplateName($channel);
        $variables = $this->prepareVariables($notification, $additionalVariables);

        try {
            return $this->twig->render($templateName, $variables);
        } catch (\Exception $e) {
            // Fallback to plain text if template fails
            return $this->renderFallback($notification);
        }
    }

    /**
     * Get all available template variables.
     */
    public function getAvailableVariables(): array
    {
        return TemplateVariables::getAll();
    }

    /**
     * Prepare template variables from notification.
     */
    private function prepareVariables(Notification $notification, array $additional = []): array
    {
        $variables = [
            TemplateVariables::TITLE => $notification->getTitle(),
            TemplateVariables::MESSAGE => $notification->getMessage(),
            TemplateVariables::RULE_NAME => $notification->getRuleName(),
            TemplateVariables::STATUS => $notification->getStatus(),
            TemplateVariables::TIMESTAMP => new \DateTime(),
            TemplateVariables::METADATA => $notification->getMetadata(),
            TemplateVariables::IS_SUCCESS => $notification->isSuccess(),
            TemplateVariables::IS_FAILURE => $notification->isFailure(),
        ];

        // Add metadata as individual variables
        foreach ($notification->getMetadata() as $key => $value) {
            $variables['meta_'.$key] = $value;
        }

        return array_merge($variables, $additional);
    }

    /**
     * Get template name for channel.
     */
    private function getTemplateName(string $channel): string
    {
        return "notifications/{$channel}.twig";
    }

    /**
     * Fallback rendering without template.
     */
    private function renderFallback(Notification $notification): string
    {
        return sprintf(
            "[%s] %s\n\n%s\n\nRule: %s\nStatus: %s",
            strtoupper($notification->getStatus()),
            $notification->getTitle(),
            $notification->getMessage(),
            $notification->getRuleName(),
            $notification->getStatus()
        );
    }
}
