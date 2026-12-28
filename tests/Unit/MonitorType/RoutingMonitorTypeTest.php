<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\MonitorType;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use SymfonyOpenSystemMonitor\MonitorType\RoutingMonitorType;

class RoutingMonitorTypeTest extends TestCase
{
    public function testGetName(): void
    {
        $router = $this->createStub(RouterInterface::class);
        $kernel = $this->createStub(KernelInterface::class);
        $monitor = new RoutingMonitorType($router, $kernel);

        $this->assertEquals('routing', $monitor->getName());
    }

    public function testSupports(): void
    {
        $router = $this->createStub(RouterInterface::class);
        $kernel = $this->createStub(KernelInterface::class);
        $monitor = new RoutingMonitorType($router, $kernel);

        $this->assertTrue($monitor->supports('routing'));
        $this->assertFalse($monitor->supports('url'));
    }

    public function testExecuteWithExistingRoute(): void
    {
        $route = new Route('/admin/dashboard');
        $routeCollection = new RouteCollection();
        $routeCollection->add('admin_dashboard', $route);

        $router = $this->createMock(RouterInterface::class);
        $router->expects($this->once())->method('generate')
            ->with('admin_dashboard', [], RouterInterface::ABSOLUTE_URL)
            ->willReturn('https://example.com/admin/dashboard');
        $router->method('getRouteCollection')->willReturn($routeCollection);

        $kernel = $this->createStub(KernelInterface::class);
        $monitor = new RoutingMonitorType($router, $kernel);

        $result = $monitor->execute([
            'route' => 'admin_dashboard',
            'parameters' => [],
        ]);

        $this->assertTrue($result->isSuccess());
        $this->assertStringContainsString('exists', $result->getMessage());
    }

    public function testExecuteWithNonExistingRoute(): void
    {
        $routeCollection = new RouteCollection();

        $router = $this->createStub(RouterInterface::class);
        $router->method('getRouteCollection')->willReturn($routeCollection);

        $kernel = $this->createStub(KernelInterface::class);
        $monitor = new RoutingMonitorType($router, $kernel);

        $result = $monitor->execute([
            'route' => 'non_existing_route',
        ]);

        $this->assertFalse($result->isSuccess());
        $this->assertStringContainsString('not found', $result->getMessage());
    }

    public function testExecuteThrowsExceptionOnMissingRoute(): void
    {
        $router = $this->createStub(RouterInterface::class);
        $kernel = $this->createStub(KernelInterface::class);
        $monitor = new RoutingMonitorType($router, $kernel);

        $this->expectException(\InvalidArgumentException::class);
        $monitor->execute([]);
    }
}
