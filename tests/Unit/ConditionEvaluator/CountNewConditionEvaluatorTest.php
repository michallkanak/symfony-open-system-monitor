<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\ConditionEvaluator\CountNewConditionEvaluator;

class CountNewConditionEvaluatorTest extends TestCase
{
    public function testGetName(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $evaluator = new CountNewConditionEvaluator($em);

        $this->assertEquals('count_new', $evaluator->getName());
    }

    public function testSupports(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $evaluator = new CountNewConditionEvaluator($em);

        $this->assertTrue($evaluator->supports('count_new'));
        $this->assertFalse($evaluator->supports('count_modified'));
    }

    public function testEvaluatePassesWhenAboveThreshold(): void
    {
        $query = $this->createStub(Query::class);
        $query->method('getSingleScalarResult')->willReturn(150);

        $qb = $this->createStub(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('where')->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('createQueryBuilder')->willReturn($qb);

        $evaluator = new CountNewConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'entity_class' => 'App\\Entity\\User',
            'field' => 'createdAt',
            'time_period' => '1 hour',
            'operator' => '>',
            'threshold' => 100,
        ]);

        $this->assertTrue($result->passes());
        $this->assertEquals(150, $result->getActualValue());
        $this->assertEquals(100, $result->getExpectedValue());
    }

    public function testEvaluateFailsWhenBelowThreshold(): void
    {
        $query = $this->createStub(Query::class);
        $query->method('getSingleScalarResult')->willReturn(50);

        $qb = $this->createStub(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('where')->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('createQueryBuilder')->willReturn($qb);

        $evaluator = new CountNewConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'entity_class' => 'App\\Entity\\User',
            'threshold' => 100,
            'operator' => '>',
        ]);

        $this->assertFalse($result->passes());
    }

    public function testEvaluateThrowsExceptionOnMissingEntityClass(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $evaluator = new CountNewConditionEvaluator($em);

        $this->expectException(\InvalidArgumentException::class);
        $evaluator->evaluate(['threshold' => 100]);
    }
}
