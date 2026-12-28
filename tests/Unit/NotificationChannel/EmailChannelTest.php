<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\NotificationChannel;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use SymfonyOpenSystemMonitor\Core\Notification\Notification;
use SymfonyOpenSystemMonitor\NotificationChannel\EmailChannel;
use Twig\Environment;

class EmailChannelTest extends TestCase
{
    public function testGetName(): void
    {
        $twig = $this->createStub(Environment::class);
        $mailer = $this->createStub(MailerInterface::class);
        $channel = new EmailChannel($twig, $mailer);

        $this->assertEquals('email', $channel->getName());
    }

    public function testSupports(): void
    {
        $twig = $this->createStub(Environment::class);
        $mailer = $this->createStub(MailerInterface::class);
        $channel = new EmailChannel($twig, $mailer);

        $this->assertTrue($channel->supports('email'));
        $this->assertFalse($channel->supports('telegram'));
    }

    public function testSend(): void
    {
        $notification = new Notification(
            title: 'Test Alert',
            message: 'Test message',
            ruleName: 'Test Rule',
            status: 'failure',
            metadata: ['key' => 'value']
        );

        $twig = $this->createStub(Environment::class);
        $twig->method('render')
            ->willReturn('Test Rule Content');

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects($this->once())
            ->method('send')
            ->with($this->callback(function (Email $email) {
                return 'admin@example.com' === $email->getTo()[0]->getAddress()
                    && str_contains($email->getHtmlBody(), 'Test Rule');
            }));

        $channel = new EmailChannel($twig, $mailer);
        $channel->send($notification, [
            'to' => 'admin@example.com',
            'from' => 'monitor@example.com',
        ]);
    }

    public function testSendThrowsExceptionOnMissingTo(): void
    {
        $twig = $this->createStub(Environment::class);
        $mailer = $this->createStub(MailerInterface::class);
        $channel = new EmailChannel($twig, $mailer);
        $notification = new Notification('Test', 'Message', 'Rule', 'failure');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Email "to" address is required');
        $channel->send($notification, ['from' => 'test@example.com']);
    }

    public function testSendThrowsExceptionOnMissingFrom(): void
    {
        $twig = $this->createStub(Environment::class);
        $mailer = $this->createStub(MailerInterface::class);
        $channel = new EmailChannel($twig, $mailer);
        $notification = new Notification('Test', 'Message', 'Rule', 'failure');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Email "from" address is required');
        $channel->send($notification, ['to' => 'admin@example.com']);
    }

    public function testSendWithSmtpConfig(): void
    {
        // Create channel with SMTP config (no injected mailer)
        $twig = $this->createStub(Environment::class);
        $channel = new EmailChannel(
            $twig,
            null, // no default mailer
            'smtp.example.com', // Use fake SMTP to avoid real connection
            587,
            'user@example.com',
            'password',
            'tls'
        );

        // Verify channel was created successfully with SMTP config
        $this->assertEquals('email', $channel->getName());
        $this->assertTrue($channel->supports('email'));
    }

    public function testThrowsExceptionWhenNoMailerConfigured(): void
    {
        // No default mailer, no SMTP config
        $twig = $this->createStub(Environment::class);
        $channel = new EmailChannel($twig);
        $notification = new Notification('Test', 'Message', 'Rule', 'failure');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No mailer configured');

        $channel->send($notification, [
            'to' => 'admin@example.com',
            'from' => 'monitor@example.com',
        ]);
    }
}
