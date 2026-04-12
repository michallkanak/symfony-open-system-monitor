<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use SymfonyOpenSystemMonitor\Core\RuleEngine\RuleEngine;
use SymfonyOpenSystemMonitor\Storage\AlertStateStorageInterface;
use SymfonyOpenSystemMonitor\Storage\LogStorageInterface;

class StatusPageController extends AbstractController
{
    public function __construct(
        private RuleEngine $ruleEngine,
        private LogStorageInterface $logStorage,
        private AlertStateStorageInterface $alertStateStorage,
        private array $config
    ) {
    }

    #[Route('/monitoring/status', name: 'monitor_status_page', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $statusPageConfig = $this->config['status_page'] ?? [];

        if (! ($statusPageConfig['enabled'] ?? true)) {
            throw $this->createNotFoundException('Status page is disabled');
        }

        $password = $statusPageConfig['password'] ?? null;

        // Check authentication
        if (null !== $password) {
            $sessionPassword = $request->getSession()->get('monitor_authenticated');
            $submittedPassword = $request->request->get('password');

            if (null !== $submittedPassword) {
                if ($submittedPassword === $password) {
                    $request->getSession()->set('monitor_authenticated', true);

                    return $this->redirectToRoute('monitor_status_page');
                }
                $this->addFlash('error', 'Invalid password');
            }

            if (! $sessionPassword) {
                return $this->render('@SymfonyOpenSystemMonitor/status/login.html.twig');
            }
        }

        // Get all rules
        $rules = $this->ruleEngine->loadRules();

        // Get status for each rule
        $rulesStatus = [];
        $now = new \DateTimeImmutable();

        foreach ($rules as $rule) {
            $ruleId = md5($rule['name']);
            $alertState = $this->alertStateStorage->get($ruleId);
            $recentLogs = $this->logStorage->findByRule($ruleId, 10);

            // Get availability stats - prefer cached from AlertState, fallback to storage
            $availability = $alertState?->getAvailability();
            $logCount = $alertState?->getTotalChecks() ?? 0;

            // If no cached availability, calculate from storage (for backwards compatibility)
            if (null === $availability && null !== $this->logStorage) {
                $availabilityStats = $this->logStorage->getAvailabilityStats($ruleId);
                $logCount = $availabilityStats['total'];
                if ($logCount > 0) {
                    $availability = round(($availabilityStats['success'] / $logCount) * 100, 1);
                }
            }

            $lastCheck = $alertState?->getLastCheckAt();
            $cronExpression = $rule['schedule']['cron'];

            // Calculate if overdue based on cron expression
            $isOverdue = false;
            if (null !== $lastCheck) {
                $expectedInterval = $this->getExpectedIntervalFromCron($cronExpression);
                $elapsed = $now->getTimestamp() - $lastCheck->getTimestamp();
                // Consider overdue if more than 2x the expected interval has passed
                $isOverdue = $elapsed > ($expectedInterval * 2);
            }

            $rulesStatus[] = [
                'name' => $rule['name'],
                'type' => $rule['type'],
                'schedule' => $cronExpression,
                'schedule_human' => $this->cronToHumanReadable($cronExpression),
                'status' => $alertState?->getCurrentState() ?? 'ok',
                'last_check' => $lastCheck,
                'recent_logs' => $recentLogs,
                'is_overdue' => $isOverdue,
                'availability' => $availability,
                'log_count' => $logCount,
            ];
        }

        // Sort by status priority: failure first, then warning, then ok
        $statusPriority = ['failure' => 0, 'warning' => 1, 'ok' => 2];
        usort($rulesStatus, function ($a, $b) use ($statusPriority) {
            $priorityA = $statusPriority[$a['status']] ?? 3;
            $priorityB = $statusPriority[$b['status']] ?? 3;

            return $priorityA <=> $priorityB;
        });

        // Calculate overall statistics
        $totalRules = count($rulesStatus);
        $okCount = count(array_filter($rulesStatus, fn ($r) => 'ok' === $r['status']));
        $failureCount = count(array_filter($rulesStatus, fn ($r) => 'failure' === $r['status']));
        $warningCount = count(array_filter($rulesStatus, fn ($r) => 'warning' === $r['status']));

        return $this->render('@SymfonyOpenSystemMonitor/status/index.html.twig', [
            'rules' => $rulesStatus,
            'stats' => [
                'total' => $totalRules,
                'ok' => $okCount,
                'failure' => $failureCount,
                'warning' => $warningCount,
            ],
        ]);
    }

    #[Route('/monitoring/status/logout', name: 'monitor_status_logout', methods: ['GET'])]
    public function logout(Request $request): Response
    {
        $request->getSession()->remove('monitor_authenticated');

        return $this->redirectToRoute('monitor_status_page');
    }

    /**
     * Calculate expected interval in seconds from cron expression.
     */
    private function getExpectedIntervalFromCron(string $cron): int
    {
        $parts = explode(' ', trim($cron));
        if (count($parts) < 5) {
            return 60; // Default 1 minute
        }

        [$minute, $hour, $dayOfMonth, $month, $dayOfWeek] = $parts;

        // Simple heuristics based on cron patterns
        if ('*' === $minute) {
            return 60; // Every minute
        }

        if (str_starts_with($minute, '*/')) {
            $interval = (int) substr($minute, 2);

            return $interval * 60; // Every N minutes
        }

        if ('*' === $hour && is_numeric($minute)) {
            return 3600; // Every hour at specific minute
        }

        if ('*' === $dayOfMonth && is_numeric($hour)) {
            return 86400; // Daily
        }

        if ('*' !== $dayOfWeek && '*' === $dayOfMonth) {
            return 604800; // Weekly
        }

        // Default to 1 hour if cannot determine
        return 3600;
    }

    /**
     * Convert cron expression to translatable format.
     *
     * @return array{key: string, params: array<string, mixed>}
     */
    private function cronToHumanReadable(string $cron): array
    {
        $parts = explode(' ', trim($cron));
        if (count($parts) < 5) {
            return ['key' => 'schedule.raw', 'params' => ['cron' => $cron]];
        }

        [$minute, $hour, $dayOfMonth, $month, $dayOfWeek] = $parts;

        // Every minute
        if ('*' === $minute && '*' === $hour) {
            return ['key' => 'schedule.every_minute', 'params' => []];
        }

        // Every N minutes
        if (str_starts_with($minute, '*/')) {
            $interval = (int) substr($minute, 2);

            return ['key' => 'schedule.every_n_minutes', 'params' => ['n' => $interval]];
        }

        // Every hour at specific minute
        if ('*' === $hour && is_numeric($minute)) {
            return ['key' => 'schedule.hourly_at', 'params' => ['minute' => $minute]];
        }

        // Daily at specific time
        if ('*' === $dayOfMonth && '*' === $month && '*' === $dayOfWeek && is_numeric($hour) && is_numeric($minute)) {
            return ['key' => 'schedule.daily_at', 'params' => ['time' => sprintf('%02d:%02d', (int) $hour, (int) $minute)]];
        }

        // Weekly
        if ('*' !== $dayOfWeek) {
            $dayNum = (int) $dayOfWeek;
            if (is_numeric($hour) && is_numeric($minute)) {
                return ['key' => 'schedule.weekly_at', 'params' => [
                    'day' => $dayNum,
                    'time' => sprintf('%02d:%02d', (int) $hour, (int) $minute),
                ]];
            }

            return ['key' => 'schedule.weekly_on', 'params' => ['day' => $dayNum]];
        }

        // Monthly
        if ('*' !== $dayOfMonth && is_numeric($dayOfMonth)) {
            return ['key' => 'schedule.monthly_on', 'params' => ['day' => (int) $dayOfMonth]];
        }

        // Return original if can't parse
        return ['key' => 'schedule.raw', 'params' => ['cron' => $cron]];
    }
}
