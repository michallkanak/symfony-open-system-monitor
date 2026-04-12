<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Storage;

use SymfonyOpenSystemMonitor\Entity\MonitorLog;

class FilesystemLogStorage implements LogStorageInterface
{
    private string $logPath;

    public function __construct(string $logPath)
    {
        $this->logPath = rtrim($logPath, '/');

        if (! is_dir($this->logPath)) {
            mkdir($this->logPath, 0755, true);
        }
    }

    public function save(MonitorLog $log): void
    {
        $filename = sprintf(
            '%s/log_%s_%s.json',
            $this->logPath,
            $log->getRuleId(),
            $log->getTimestamp()->format('Y-m-d_H-i-s')
        );

        $data = [
            'rule_id' => $log->getRuleId(),
            'timestamp' => $log->getTimestamp()->format('c'),
            'success' => $log->isSuccess(),
            'response_time' => $log->getResponseTime(),
            'message' => $log->getMessage(),
            'metadata' => $log->getMetadata(),
        ];

        file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT));
    }

    public function findByRule(string $ruleId, int $limit = 100): array
    {
        $pattern = sprintf('%s/log_%s_*.json', $this->logPath, $ruleId);
        $files = glob($pattern);

        if (false === $files) {
            return [];
        }

        // Sort by modification time, newest first
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        $files = array_slice($files, 0, $limit);

        return array_map(fn ($file) => $this->loadLogFromFile($file), $files);
    }

    public function findRecent(int $limit = 100): array
    {
        $pattern = sprintf('%s/log_*.json', $this->logPath);
        $files = glob($pattern);

        if (false === $files) {
            return [];
        }

        // Sort by modification time, newest first
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        $files = array_slice($files, 0, $limit);

        return array_map(fn ($file) => $this->loadLogFromFile($file), $files);
    }

    public function cleanup(int $olderThanDays): int
    {
        $pattern = sprintf('%s/log_*.json', $this->logPath);
        $files = glob($pattern);

        if (false === $files) {
            return 0;
        }

        $threshold = time() - ($olderThanDays * 86400);
        $deleted = 0;

        foreach ($files as $file) {
            if (filemtime($file) < $threshold) {
                unlink($file);
                ++$deleted;
            }
        }

        return $deleted;
    }

    private function loadLogFromFile(string $filename): MonitorLog
    {
        $content = file_get_contents($filename);
        if (false === $content) {
            throw new \RuntimeException("Failed to read log file: {$filename}");
        }

        $data = json_decode($content, true);

        return new MonitorLog(
            ruleId: $data['rule_id'],
            success: $data['success'],
            message: $data['message'] ?? null,
            responseTime: $data['response_time'] ?? null,
            metadata: $data['metadata'] ?? []
        );
    }

    public function getAvailabilityStats(string $ruleId): array
    {
        $pattern = sprintf('%s/log_%s_*.json', $this->logPath, $ruleId);
        $files = glob($pattern);

        if (false === $files || empty($files)) {
            return ['total' => 0, 'success' => 0];
        }

        $total = count($files);
        $success = 0;

        foreach ($files as $file) {
            $content = file_get_contents($file);
            if (false !== $content) {
                $data = json_decode($content, true);
                if (! empty($data['success'])) {
                    ++$success;
                }
            }
        }

        return ['total' => $total, 'success' => $success];
    }
}
