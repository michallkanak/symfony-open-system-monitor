<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\ConditionEvaluator\PercentageChangeConditionEvaluator;

class PercentageChangeConditionEvaluatorTest extends TestCase
{
    public function testGetName(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $evaluator = new PercentageChangeConditionEvaluator($em);

        $this->assertEquals('percentage_change', $evaluator->getName());
    }
}
