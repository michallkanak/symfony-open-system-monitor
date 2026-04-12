<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\NotificationChannel;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use SymfonyOpenSystemMonitor\Core\Notification\Notification;
use Twig\Environment;

class TelegramChannel implements NotificationChannelInterface
{
    public function __construct(
        private Environment $twig,
        private HttpClientInterface $httpClient
    ) {
    }

    public function getName(): string
    {
        return 'telegram';
    }

    public function supports(string $channel): bool
    {
        return 'telegram' === $channel;
    }

    public function send(Notification $notification, array $config): void
    {
        $botToken = $config['bot_token'] ?? throw new \InvalidArgumentException('Telegram bot_token is required');
        $chatId = $config['chat_id'] ?? throw new \InvalidArgumentException('Telegram chat_id is required');

        $context = $this->buildTemplateContext($notification);
        $text = $this->twig->render('@SymfonyOpenSystemMonitor/notifications/telegram.twig', $context);

        $url = sprintf('https://api.telegram.org/bot%s/sendMessage', $botToken);

        $this->httpClient->request('POST', $url, [
            'json' => [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'Markdown',
            ],
            'timeout' => 10,
        ]);
    }

    /**
     * Build template context from notification.
     *
     * @return array<string, mixed>
     */
    private function buildTemplateContext(Notification $notification): array
    {
        $context = [
            'title' => $notification->getTitle(),
            'message' => $notification->getMessage(),
            'rule_name' => $notification->getRuleName(),
            'status' => $notification->getStatus(),
            'is_success' => $notification->isSuccess(),
            'is_failure' => 'failure' === $notification->getStatus(),
            'timestamp' => new \DateTime(),
            'metadata' => $notification->getMetadata(),
        ];

        foreach ($notification->getMetadata() as $key => $value) {
            $context['meta_'.$key] = $this->formatValue($value);
        }

        return $context;
    }

    private function formatValue(mixed $value): string
    {
        if (is_array($value)) {
            return json_encode($value) ?: '[]';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (null === $value) {
            return 'null';
        }

        return (string) $value;
    }
}
