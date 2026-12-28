<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\ConditionEvaluator\SumValueConditionEvaluator;

class SumValueConditionEvaluatorTest extends TestCase
{
    public function testGetName(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $evaluator = new SumValueConditionEvaluator($em);

        $this->assertEquals('sum_value', $evaluator->getName());
    }

    public function testSupports(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $evaluator = new SumValueConditionEvaluator($em);

        $this->assertTrue($evaluator->supports('sum_value'));
        $this->assertFalse($evaluator->supports('average_value'));
    }

    public function testEvaluateSumAboveThreshold(): void
    {
        $query = $this->createStub(Query::class);
        $query->method('getSingleScalarResult')->willReturn(15000.50);

        $qb = $this->createStub(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('where')->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('createQueryBuilder')->willReturn($qb);

        $evaluator = new SumValueConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'entity_class' => 'App\\Entity\\Order',
            'field' => 'total',
            'sum_field' => 'amount',
            'time_period' => '1 hour',
            'operator' => '>',
            'threshold' => 10000,
        ]);

        $this->assertTrue($result->passes());
        $this->assertEquals(15000.50, $result->getActualValue());
        $this->assertEquals(10000, $result->getExpectedValue());
    }

    public function testEvaluateSumBelowThreshold(): void
    {
        $query = $this->createStub(Query::class);
        $query->method('getSingleScalarResult')->willReturn(5000);

        $qb = $this->createStub(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('where')->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('createQueryBuilder')->willReturn($qb);

        $evaluator = new SumValueConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'entity_class' => 'App\\Entity\\Sale',
            'field' => 'amount',
            'threshold' => 10000,
            'operator' => '>',
        ]);

        $this->assertFalse($result->passes());
        $this->assertEquals(5000, $result->getActualValue());
    }

    public function testEvaluateWithoutTimePeriod(): void
    {
        $query = $this->createStub(Query::class);
        $query->method('getSingleScalarResult')->willReturn(50000);

        $qb = $this->createStub(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('createQueryBuilder')->willReturn($qb);

        $evaluator = new SumValueConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'entity_class' => 'App\\Entity\\Transaction',
            'field' => 'value',
            'threshold' => 40000,
            'operator' => '>=',
        ]);

        $this->assertTrue($result->passes());
    }

    public function testThrowsExceptionOnMissingEntityClass(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $evaluator = new SumValueConditionEvaluator($em);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('entity_class is required');

        $evaluator->evaluate(['threshold' => 100]);
    }

    public function testThrowsExceptionOnMissingField(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $evaluator = new SumValueConditionEvaluator($em);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('field is required');

        $evaluator->evaluate([
            'entity_class' => 'App\\Entity\\Order',
            'threshold' => 100,
        ]);
    }
}
