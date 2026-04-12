<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\ConditionEvaluator\MinMaxValueConditionEvaluator;

class MinMaxValueConditionEvaluatorTest extends TestCase
{
    public function testGetName(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $evaluator = new MinMaxValueConditionEvaluator($em);

        $this->assertEquals('min_max_value', $evaluator->getName());
    }

    public function testEvaluateMaxValue(): void
    {
        $query = $this->createMock(Query::class);
        $query->method('getSingleScalarResult')->willReturn(50000);

        $qb = $this->createMock(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('where')->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('createQueryBuilder')->willReturn($qb);

        $evaluator = new MinMaxValueConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'entity_class' => 'App\\Entity\\Order',
            'field' => 'total',
            'aggregation' => 'max',
            'threshold' => 40000,
            'operator' => '>',
        ]);

        $this->assertTrue($result->passes());
        $this->assertEquals(50000, $result->getActualValue());
    }

    public function testEvaluateMinValue(): void
    {
        $query = $this->createMock(Query::class);
        $query->method('getSingleScalarResult')->willReturn(10);

        $qb = $this->createMock(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('createQueryBuilder')->willReturn($qb);

        $evaluator = new MinMaxValueConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'entity_class' => 'App\\Entity\\Product',
            'field' => 'stock',
            'aggregation' => 'min',
            'threshold' => 5,
            'operator' => '>',
        ]);

        $this->assertTrue($result->passes());
    }

    public function testThrowsExceptionOnInvalidAggregation(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $evaluator = new MinMaxValueConditionEvaluator($em);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("aggregation must be 'min' or 'max'");

        $evaluator->evaluate([
            'entity_class' => 'App\\Entity\\Order',
            'field' => 'total',
            'aggregation' => 'avg', // Invalid
            'threshold' => 100,
        ]);
    }
}
