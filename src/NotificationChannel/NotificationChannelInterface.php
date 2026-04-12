<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\NotificationChannel;

use SymfonyOpenSystemMonitor\Core\Notification\Notification;

interface NotificationChannelInterface
{
    /**
     * Get the unique name of this notification channel.
     */
    public function getName(): string;

    /**
     * Send a notification.
     *
     * @param array<string, mixed> $config Channel-specific configuration
     *
     * @throws \Exception If sending fails
     */
    public function send(Notification $notification, array $config): void;

    /**
     * Check if this channel supports the given type.
     */
    public function supports(string $channel): bool;
}
