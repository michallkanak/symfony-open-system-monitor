<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\MonitorType;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use SymfonyOpenSystemMonitor\MonitorType\UrlMonitorType;

class UrlMonitorTypeTest extends TestCase
{
    public function testGetName(): void
    {
        $httpClient = new MockHttpClient();
        $monitor = new UrlMonitorType($httpClient);

        $this->assertEquals('url', $monitor->getName());
    }

    public function testSupports(): void
    {
        $httpClient = new MockHttpClient();
        $monitor = new UrlMonitorType($httpClient);

        $this->assertTrue($monitor->supports('url'));
        $this->assertFalse($monitor->supports('routing'));
    }

    public function testExecuteSuccessful(): void
    {
        $mockResponse = new MockResponse('OK', ['http_code' => 200]);
        $httpClient = new MockHttpClient($mockResponse);
        $monitor = new UrlMonitorType($httpClient);

        $result = $monitor->execute([
            'url' => 'https://example.com',
            'expected_status' => 200,
        ]);

        $this->assertTrue($result->isSuccess());
        $this->assertStringContainsString('successfully', $result->getMessage());
        $this->assertNotNull($result->getResponseTime());
    }

    public function testExecuteWrongStatusCode(): void
    {
        $mockResponse = new MockResponse('Not Found', ['http_code' => 404]);
        $httpClient = new MockHttpClient($mockResponse);
        $monitor = new UrlMonitorType($httpClient);

        $result = $monitor->execute([
            'url' => 'https://example.com',
            'expected_status' => 200,
        ]);

        $this->assertFalse($result->isSuccess());
        $this->assertStringContainsString('404', $result->getMessage());
    }

    public function testExecuteWithContentPattern(): void
    {
        $mockResponse = new MockResponse('{"status":"healthy"}', ['http_code' => 200]);
        $httpClient = new MockHttpClient($mockResponse);
        $monitor = new UrlMonitorType($httpClient);

        $result = $monitor->execute([
            'url' => 'https://example.com/health',
            'expected_status' => 200,
            'content_pattern' => '/"status":"healthy"/',
        ]);

        $this->assertTrue($result->isSuccess());
    }

    public function testExecuteWithWrongContentPattern(): void
    {
        $mockResponse = new MockResponse('{"status":"unhealthy"}', ['http_code' => 200]);
        $httpClient = new MockHttpClient($mockResponse);
        $monitor = new UrlMonitorType($httpClient);

        $result = $monitor->execute([
            'url' => 'https://example.com/health',
            'expected_status' => 200,
            'content_pattern' => '/"status":"healthy"/',
        ]);

        $this->assertFalse($result->isSuccess());
        $this->assertStringContainsString('pattern', $result->getMessage());
    }

    public function testExecuteThrowsExceptionOnMissingUrl(): void
    {
        $httpClient = new MockHttpClient();
        $monitor = new UrlMonitorType($httpClient);

        $this->expectException(\InvalidArgumentException::class);
        $monitor->execute([]);
    }
}
