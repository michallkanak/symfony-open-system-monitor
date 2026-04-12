<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\NotificationChannel;

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;
use SymfonyOpenSystemMonitor\Core\Notification\Notification;
use Twig\Environment;

class EmailChannel implements NotificationChannelInterface
{
    private ?MailerInterface $smtpMailer = null;

    public function __construct(
        private Environment $twig,
        private ?MailerInterface $mailer = null,
        private ?string $smtpHost = null,
        private ?int $smtpPort = null,
        private ?string $smtpUsername = null,
        private ?string $smtpPassword = null,
        private ?string $smtpEncryption = null
    ) {
    }

    public function getName(): string
    {
        return 'email';
    }

    public function supports(string $channel): bool
    {
        return 'email' === $channel;
    }

    public function send(Notification $notification, array $config): void
    {
        $to = $config['to'] ?? throw new \InvalidArgumentException('Email "to" address is required');
        $from = $config['from'] ?? throw new \InvalidArgumentException('Email "from" address is required');
        $subject = $config['subject'] ?? sprintf('Monitor Alert: %s', $notification->getRuleName());

        $mailer = $this->getMailer();
        $context = $this->buildTemplateContext($notification);

        $email = (new Email())
            ->from($from)
            ->to($to)
            ->subject($subject)
            ->text($this->twig->render('@SymfonyOpenSystemMonitor/notifications/email.txt.twig', $context))
            ->html($this->twig->render('@SymfonyOpenSystemMonitor/notifications/email.html.twig', $context));

        $mailer->send($email);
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

        // Add metadata as individual variables with meta_ prefix
        foreach ($notification->getMetadata() as $key => $value) {
            $context['meta_'.$key] = $value;
        }

        return $context;
    }

    private function getMailer(): MailerInterface
    {
        // If SMTP env vars configured, create SMTP mailer
        if ($this->smtpHost) {
            if (null === $this->smtpMailer) {
                $this->smtpMailer = $this->createSmtpMailer();
            }

            return $this->smtpMailer;
        }

        // Otherwise use injected mailer
        if (null === $this->mailer) {
            throw new \RuntimeException('No mailer configured. Either set SMTP_* environment variables or configure MAILER_DSN');
        }

        return $this->mailer;
    }

    private function createSmtpMailer(): MailerInterface
    {
        // Build DSN string based on encryption
        $scheme = match ($this->smtpEncryption) {
            'ssl' => 'smtps',  // SMTP over SSL (port 465)
            default => 'smtp', // SMTP with STARTTLS (port 587) or no encryption
        };

        $port = $this->smtpPort ?? ('smtps' === $scheme ? 465 : 587);

        // Build DSN
        if ($this->smtpUsername && $this->smtpPassword) {
            $dsn = sprintf(
                '%s://%s:%s@%s:%d',
                $scheme,
                urlencode($this->smtpUsername),
                urlencode($this->smtpPassword),
                $this->smtpHost,
                $port
            );
        } else {
            $dsn = sprintf(
                '%s://%s:%d',
                $scheme,
                $this->smtpHost,
                $port
            );
        }

        $transport = Transport::fromDsn($dsn);

        return new Mailer($transport);
    }
}
