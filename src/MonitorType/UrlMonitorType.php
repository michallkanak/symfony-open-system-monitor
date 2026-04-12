<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\MonitorType;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use SymfonyOpenSystemMonitor\Core\Monitor\MonitorResult;

class UrlMonitorType implements MonitorTypeInterface
{
    public function __construct(
        private HttpClientInterface $httpClient
    ) {
    }

    public function getName(): string
    {
        return 'url';
    }

    public function supports(string $type): bool
    {
        return 'url' === $type;
    }

    public function execute(array $config): MonitorResult
    {
        $url = $config['url'] ?? throw new \InvalidArgumentException('URL is required');
        $method = $config['method'] ?? 'GET';
        $expectedStatus = $config['expected_status'] ?? 200;
        $timeout = $config['timeout'] ?? 10;
        $headers = $config['headers'] ?? [];
        $body = $config['body'] ?? null;
        $contentPattern = $config['content_pattern'] ?? null;

        $startTime = microtime(true);

        try {
            $options = [
                'timeout' => $timeout,
                'headers' => $headers,
            ];

            if (null !== $body) {
                $options['body'] = $body;
            }

            $response = $this->httpClient->request($method, $url, $options);
            $statusCode = $response->getStatusCode();
            $content = $response->getContent(false); // false = don't throw on error status

            $responseTime = (microtime(true) - $startTime) * 1000; // Convert to ms

            // Check status code
            if ($statusCode !== $expectedStatus) {
                return new MonitorResult(
                    success: false,
                    message: sprintf(
                        'Unexpected status code: %d (expected %d)',
                        $statusCode,
                        $expectedStatus
                    ),
                    responseTime: $responseTime,
                    metadata: [
                        'status_code' => $statusCode,
                        'url' => $url,
                    ]
                );
            }

            // Check content pattern if specified
            if (null !== $contentPattern && ! preg_match($contentPattern, $content)) {
                return new MonitorResult(
                    success: false,
                    message: 'Content does not match expected pattern',
                    responseTime: $responseTime,
                    metadata: [
                        'status_code' => $statusCode,
                        'pattern' => $contentPattern,
                        'url' => $url,
                    ]
                );
            }

            return new MonitorResult(
                success: true,
                message: sprintf('URL %s responded successfully', $url),
                responseTime: $responseTime,
                metadata: [
                    'status_code' => $statusCode,
                    'url' => $url,
                ]
            );
        } catch (\Exception $e) {
            $responseTime = (microtime(true) - $startTime) * 1000;

            return new MonitorResult(
                success: false,
                message: sprintf('Request failed: %s', $e->getMessage()),
                responseTime: $responseTime,
                metadata: [
                    'error' => $e->getMessage(),
                    'url' => $url,
                ]
            );
        }
    }
}
