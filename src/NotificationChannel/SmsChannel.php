<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\NotificationChannel;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use SymfonyOpenSystemMonitor\Core\Notification\Notification;
use Twig\Environment;

class SmsChannel implements NotificationChannelInterface
{
    public function __construct(
        private Environment $twig,
        private HttpClientInterface $httpClient
    ) {
    }

    public function getName(): string
    {
        return 'sms';
    }

    public function supports(string $channel): bool
    {
        return 'sms' === $channel;
    }

    public function send(Notification $notification, array $config): void
    {
        $to = $config['to'] ?? throw new \InvalidArgumentException('SMS "to" phone number is required');
        $token = $config['token'] ?? throw new \InvalidArgumentException('SMSAPI token is required');
        $from = $config['from'] ?? 'Monitor';
        $test = $config['test'] ?? 0;

        $context = $this->buildTemplateContext($notification);
        $message = $this->twig->render('@SymfonyOpenSystemMonitor/notifications/sms.twig', $context);

        // Trim whitespace from template
        $message = trim($message);

        // Truncate to 160 characters for SMS
        if (strlen($message) > 160) {
            $message = substr($message, 0, 157).'...';
        }

        // SMSAPI.pl integration
        $url = 'https://api.smsapi.pl/sms.do';

        $this->httpClient->request('POST', $url, [
            'body' => [
                'to' => $to,
                'from' => $from,
                'message' => $message,
                'format' => 'json',
                'normalize' => 1,
                'test' => $test,
            ],
            'headers' => [
                'Authorization' => 'Bearer '.$token,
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
        return [
            'title' => $notification->getTitle(),
            'message' => $notification->getMessage(),
            'rule_name' => $notification->getRuleName(),
            'status' => $notification->getStatus(),
            'is_success' => $notification->isSuccess(),
            'is_failure' => 'failure' === $notification->getStatus(),
            'timestamp' => new \DateTime(),
            'metadata' => $notification->getMetadata(),
        ];
    }
}
