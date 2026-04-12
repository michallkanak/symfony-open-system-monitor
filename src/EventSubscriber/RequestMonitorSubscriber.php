<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\EventSubscriber;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use SymfonyOpenSystemMonitor\Core\RuleEngineInterface;

/**
 * Monitors rules execution on request terminate event
 * Executes rules every X requests instead of cron-based.
 */
class RequestMonitorSubscriber implements EventSubscriberInterface
{
    private int $requestCounter = 0;
    private string $counterFile;

    public function __construct(
        private RuleEngineInterface $ruleEngine,
        private bool $enabled = false,
        private int $executeEveryRequests = 100, // Execute every 100 requests by default
        private ?LoggerInterface $logger = null,
        ?string $cacheDir = null
    ) {
        $this->counterFile = ($cacheDir ?? sys_get_temp_dir()).'/monitor_request_counter.txt';
        $this->loadCounter();
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::TERMINATE => ['onKernelTerminate', 0],
        ];
    }

    /**
     * Execute on request terminate.
     */
    public function onKernelTerminate(TerminateEvent $event): void
    {
        if (! $this->enabled) {
            return;
        }

        // Only on main request
        if (! $event->isMainRequest()) {
            return;
        }

        ++$this->requestCounter;
        $this->saveCounter();

        // Execute monitoring rules every X requests
        if ($this->requestCounter >= $this->executeEveryRequests) {
            $this->executeRules();
            $this->requestCounter = 0;
            $this->saveCounter();
        }
    }

    /**
     * Execute scheduled monitoring rules.
     */
    private function executeRules(): void
    {
        try {
            $results = $this->ruleEngine->executeAllDueRules();

            if ($this->logger) {
                $this->logger->info('Request-based monitoring executed', [
                    'rules_executed' => count($results),
                    'trigger_count' => $this->executeEveryRequests,
                ]);
            }
        } catch (\Exception $e) {
            if ($this->logger) {
                $this->logger->error('Request-based monitoring failed', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }
    }

    /**
     * Load request counter from file.
     */
    private function loadCounter(): void
    {
        if (file_exists($this->counterFile)) {
            $count = (int) file_get_contents($this->counterFile);
            $this->requestCounter = max(0, $count);
        }
    }

    /**
     * Save request counter to file.
     */
    private function saveCounter(): void
    {
        $dir = dirname($this->counterFile);
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        file_put_contents($this->counterFile, (string) $this->requestCounter);
    }

    /**
     * Get current counter value.
     */
    public function getCurrentCount(): int
    {
        return $this->requestCounter;
    }

    /**
     * Get remaining requests until next execution.
     */
    public function getRemainingRequests(): int
    {
        return max(0, $this->executeEveryRequests - $this->requestCounter);
    }

    /**
     * Reset counter.
     */
    public function resetCounter(): void
    {
        $this->requestCounter = 0;
        $this->saveCounter();
    }

    /**
     * Check if subscriber is enabled.
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Get execution interval.
     */
    public function getExecutionInterval(): int
    {
        return $this->executeEveryRequests;
    }
}
