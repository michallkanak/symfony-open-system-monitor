<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\NotificationChannel;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use SymfonyOpenSystemMonitor\Core\Notification\Notification;
use Twig\Environment;

class SlackChannel implements NotificationChannelInterface
{
    public function __construct(
        private Environment $twig,
        private HttpClientInterface $httpClient
    ) {
    }

    public function getName(): string
    {
        return 'slack';
    }

    public function supports(string $channel): bool
    {
        return 'slack' === $channel;
    }

    public function send(Notification $notification, array $config): void
    {
        $webhookUrl = $config['webhook_url'] ?? throw new \InvalidArgumentException('Slack webhook_url is required');
        $slackChannel = $config['channel'] ?? null;
        $username = $config['username'] ?? 'Monitor Bot';

        $context = $this->buildTemplateContext($notification);
        $context['slack_channel'] = $slackChannel;
        $context['username'] = $username;

        $jsonContent = $this->twig->render('@SymfonyOpenSystemMonitor/notifications/slack.json.twig', $context);
        $payload = json_decode($jsonContent, true);

        if (null === $payload) {
            throw new \RuntimeException('Failed to parse Slack template JSON: '.json_last_error_msg());
        }

        $this->httpClient->request('POST', $webhookUrl, [
            'json' => $payload,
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
