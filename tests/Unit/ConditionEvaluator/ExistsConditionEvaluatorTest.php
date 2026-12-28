<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\ConditionEvaluator;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\ConditionEvaluator\ExistsConditionEvaluator;

class ExistsConditionEvaluatorTest extends TestCase
{
    public function testGetName(): void
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $evaluator = new ExistsConditionEvaluator($em);

        $this->assertEquals('exists', $evaluator->getName());
    }

    public function testEntityExists(): void
    {
        $query = $this->createStub(Query::class);
        $query->method('getSingleScalarResult')->willReturn(1);

        $qb = $this->createStub(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('andWhere')->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('createQueryBuilder')->willReturn($qb);

        $evaluator = new ExistsConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'entity_class' => 'App\\Entity\\User',
            'conditions' => ['role' => 'ROLE_ADMIN'],
            'should_exist' => true,
        ]);

        $this->assertTrue($result->passes());
        $this->assertEquals(1, $result->getActualValue());
    }

    public function testEntityDoesNotExist(): void
    {
        $query = $this->createStub(Query::class);
        $query->method('getSingleScalarResult')->willReturn(0);

        $qb = $this->createStub(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('andWhere')->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('createQueryBuilder')->willReturn($qb);

        $evaluator = new ExistsConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'entity_class' => 'App\\Entity\\Config',
            'conditions' => ['key' => 'maintenance_mode'],
            'should_exist' => false, // Should NOT exist
        ]);

        $this->assertTrue($result->passes()); // Passes because it doesn't exist
    }

    public function testEntityShouldNotExistButDoes(): void
    {
        $query = $this->createStub(Query::class);
        $query->method('getSingleScalarResult')->willReturn(5);

        $qb = $this->createStub(QueryBuilder::class);
        $qb->method('select')->willReturnSelf();
        $qb->method('from')->willReturnSelf();
        $qb->method('andWhere')->willReturnSelf();
        $qb->method('setParameter')->willReturnSelf();
        $qb->method('getQuery')->willReturn($query);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('createQueryBuilder')->willReturn($qb);

        $evaluator = new ExistsConditionEvaluator($em);

        $result = $evaluator->evaluate([
            'entity_class' => 'App\\Entity\\TempFile',
            'conditions' => ['expired' => true],
            'should_exist' => false,
        ]);

        $this->assertFalse($result->passes()); // Fails because it exists
    }
}
