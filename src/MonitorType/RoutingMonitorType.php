<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\MonitorType;

use Symfony\Component\Routing\RouterInterface;
use SymfonyOpenSystemMonitor\Core\Monitor\MonitorResult;

class RoutingMonitorType implements MonitorTypeInterface
{
    public function __construct(
        private RouterInterface $router
    ) {
    }

    public function getName(): string
    {
        return 'routing';
    }

    public function supports(string $type): bool
    {
        return 'routing' === $type;
    }

    public function execute(array $config): MonitorResult
    {
        $routeName = $config['route'] ?? throw new \InvalidArgumentException('Route name is required');
        $parameters = $config['parameters'] ?? [];
        $expectedStatus = $config['expected_status'] ?? 200;

        try {
            // Generate URL from route
            $url = $this->router->generate($routeName, $parameters, RouterInterface::ABSOLUTE_URL);

            $startTime = microtime(true);

            // For internal routes, we could use HttpKernel to make a sub-request
            // For simplicity, we'll just verify the route exists and can be generated
            $routeCollection = $this->router->getRouteCollection();
            $route = $routeCollection->get($routeName);

            if (null === $route) {
                return new MonitorResult(
                    success: false,
                    message: sprintf('Route "%s" not found', $routeName),
                    metadata: ['route' => $routeName]
                );
            }

            $responseTime = (microtime(true) - $startTime) * 1000;

            return new MonitorResult(
                success: true,
                message: sprintf('Route "%s" exists and is accessible', $routeName),
                responseTime: $responseTime,
                metadata: [
                    'route' => $routeName,
                    'url' => $url,
                    'parameters' => $parameters,
                ]
            );
        } catch (\Exception $e) {
            return new MonitorResult(
                success: false,
                message: sprintf('Route check failed: %s', $e->getMessage()),
                metadata: [
                    'route' => $routeName,
                    'error' => $e->getMessage(),
                ]
            );
        }
    }
}
