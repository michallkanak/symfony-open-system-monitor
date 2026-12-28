<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\ConditionEvaluator\CustomQueryConditionEvaluator;

class CustomQueryConditionEvaluatorTest extends TestCase
{
    public function testGetName(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $evaluator = new CustomQueryConditionEvaluator($em);

        $this->assertEquals('custom_query', $evaluator->getName());
    }

    public function testEvaluateWithCustomDQL(): void
    {
        $query = $this->createStub(Query::class);
        $query->method('setParameter')->willReturnSelf();
        $query->method('getSingleScalarResult')->willReturn(150);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('createQuery')->willReturn($query);

        $evaluator = new CustomQueryConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'dql' => 'SELECT COUNT(u) FROM App\Entity\User u WHERE u.active = :active',
            'parameters' => ['active' => true],
            'threshold' => 100,
            'operator' => '>',
            'description' => 'Active users count',
        ]);

        $this->assertTrue($result->passes());
        $this->assertEquals(150, $result->getActualValue());
        $this->assertEquals(100, $result->getExpectedValue());
    }

    public function testEvaluateBelowThreshold(): void
    {
        $query = $this->createStub(Query::class);
        $query->method('setParameter')->willReturnSelf();
        $query->method('getSingleScalarResult')->willReturn(25);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('createQuery')->willReturn($query);

        $evaluator = new CustomQueryConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'dql' => 'SELECT COUNT(u) FROM App\Entity\User u',
            'threshold' => 50,
            'operator' => '>',
        ]);

        $this->assertFalse($result->passes());
    }

    public function testHandlesQueryException(): void
    {
        $query = $this->createStub(Query::class);
        $query->method('getSingleScalarResult')
            ->willThrowException(new \Exception('Query failed'));

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('createQuery')->willReturn($query);

        $evaluator = new CustomQueryConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'dql' => 'SELECT invalid FROM Invalid',
            'threshold' => 10,
        ]);

        $this->assertFalse($result->passes());
        $this->assertStringContainsString('Query failed', $result->getMessage());
    }

    public function testThrowsExceptionOnMissingDQL(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $evaluator = new CustomQueryConditionEvaluator($em);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('dql query is required');

        $evaluator->evaluate(['threshold' => 100]);
    }
}
