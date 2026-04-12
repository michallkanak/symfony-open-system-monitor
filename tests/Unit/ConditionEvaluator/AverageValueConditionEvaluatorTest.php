<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\ConditionEvaluator\AverageValueConditionEvaluator;

class AverageValueConditionEvaluatorTest extends TestCase
{
    public function testGetName(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $evaluator = new AverageValueConditionEvaluator($em);

        $this->assertEquals('average_value', $evaluator->getName());
    }

    public function testEvaluateAverageAboveThreshold(): void
    {
        $query = $this->createMock(Query::class);
        $query->method('getSingleScalarResult')->willReturn(75.5);

        $qb = $this->createMock(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('where')->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('createQueryBuilder')->willReturn($qb);

        $evaluator = new AverageValueConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'entity_class' => 'App\\Entity\\Order',
            'field' => 'total',
            'time_period' => '1 day',
            'operator' => '>',
            'threshold' => 50,
        ]);

        $this->assertTrue($result->passes());
        $this->assertEquals(75.5, $result->getActualValue());
    }

    public function testEvaluateWithoutTimePeriod(): void
    {
        $query = $this->createMock(Query::class);
        $query->method('getSingleScalarResult')->willReturn(100.0);

        $qb = $this->createMock(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('createQueryBuilder')->willReturn($qb);

        $evaluator = new AverageValueConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'entity_class' => 'App\\Entity\\Order',
            'field' => 'total',
            'operator' => '>=',
            'threshold' => 100,
        ]);

        $this->assertTrue($result->passes());
    }
}
