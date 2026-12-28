<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\MonitorType;

use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\ConditionEvaluator\ConditionEvaluatorInterface;
use SymfonyOpenSystemMonitor\Core\ConditionEvaluator\ConditionResult;
use SymfonyOpenSystemMonitor\MonitorType\EntityMonitorType;

class EntityMonitorTypeTest extends TestCase
{
    public function testGetName(): void
    {
        $monitor = new EntityMonitorType([]);

        $this->assertEquals('entity', $monitor->getName());
    }

    public function testSupports(): void
    {
        $monitor = new EntityMonitorType([]);

        $this->assertTrue($monitor->supports('entity'));
        $this->assertFalse($monitor->supports('url'));
    }

    public function testExecuteWithPassingCondition(): void
    {
        $evaluator = $this->createStub(ConditionEvaluatorInterface::class);
        $evaluator->method('getName')->willReturn('count_new');
        $evaluator->method('evaluate')
            ->willReturn(new ConditionResult(true, 100, 50, 'Passed'));

        $monitor = new EntityMonitorType([$evaluator]);

        $result = $monitor->execute([
            'entity_class' => 'App\\Entity\\User',
            'conditions' => [
                ['type' => 'count_new', 'threshold' => 50],
            ],
        ]);

        $this->assertTrue($result->isSuccess());
        $this->assertNotNull($result->getResponseTime());
    }

    public function testExecuteWithFailingCondition(): void
    {
        $evaluator = $this->createStub(ConditionEvaluatorInterface::class);
        $evaluator->method('getName')->willReturn('count_new');
        $evaluator->method('evaluate')
            ->willReturn(new ConditionResult(false, 25, 50, 'Failed'));

        $monitor = new EntityMonitorType([$evaluator]);

        $result = $monitor->execute([
            'entity_class' => 'App\\Entity\\User',
            'conditions' => [
                ['type' => 'count_new', 'threshold' => 50],
            ],
        ]);

        $this->assertFalse($result->isSuccess());
    }

    public function testExecuteWithMultipleConditions(): void
    {
        $evaluator1 = $this->createStub(ConditionEvaluatorInterface::class);
        $evaluator1->method('getName')->willReturn('count_new');
        $evaluator1->method('evaluate')
            ->willReturn(new ConditionResult(true, 100, 50, 'Condition 1 passed'));

        $evaluator2 = $this->createStub(ConditionEvaluatorInterface::class);
        $evaluator2->method('getName')->willReturn('average_value');
        $evaluator2->method('evaluate')
            ->willReturn(new ConditionResult(true, 75, 50, 'Condition 2 passed'));

        $monitor = new EntityMonitorType([$evaluator1, $evaluator2]);

        $result = $monitor->execute([
            'entity_class' => 'App\\Entity\\Order',
            'conditions' => [
                ['type' => 'count_new', 'threshold' => 50],
                ['type' => 'average_value', 'threshold' => 50],
            ],
        ]);

        $this->assertTrue($result->isSuccess());
        $metadata = $result->getMetadata();
        $this->assertArrayHasKey('conditions', $metadata);
        $this->assertCount(2, $metadata['conditions']);
    }

    public function testExecuteThrowsExceptionOnMissingEntityClass(): void
    {
        $monitor = new EntityMonitorType([]);

        $this->expectException(\InvalidArgumentException::class);
        $monitor->execute(['conditions' => []]);
    }

    public function testExecuteThrowsExceptionOnUnknownEvaluator(): void
    {
        $monitor = new EntityMonitorType([]);

        $this->expectException(\RuntimeException::class);
        $monitor->execute([
            'entity_class' => 'App\\Entity\\User',
            'conditions' => [
                ['type' => 'unknown_evaluator'],
            ],
        ]);
    }
}
