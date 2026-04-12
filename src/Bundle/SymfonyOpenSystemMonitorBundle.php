<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Bundle;

use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;
use SymfonyOpenSystemMonitor\DependencyInjection\SymfonyOpenSystemMonitorExtension;

class SymfonyOpenSystemMonitorBundle extends Bundle
{
    public function getPath(): string
    {
        return \dirname(__DIR__, 2);
    }

    public function getContainerExtension(): ?ExtensionInterface
    {
        if (null === $this->extension) {
            $this->extension = new SymfonyOpenSystemMonitorExtension();
        }

        return $this->extension ?: null;
    }
}
