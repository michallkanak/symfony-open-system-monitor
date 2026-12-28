<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Tests\Unit\Storage;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use SymfonyOpenSystemMonitor\Entity\AlertState;
use SymfonyOpenSystemMonitor\Storage\DatabaseAlertStateStorage;

class DatabaseAlertStateStorageTest extends TestCase
{
    public function testSave(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->once())->method('persist');
        $em->expects($this->once())->method('flush');

        $storage = new DatabaseAlertStateStorage($em);
        $state = new AlertState('test_rule');

        $storage->save($state);
    }

    public function testGet(): void
    {
        $state = new AlertState('existing_rule');
        $state->markAsFailure();

        $repository = $this->createMock(EntityRepository::class);
        $repository->expects($this->once())->method('findOneBy')
            ->with(['ruleId' => 'existing_rule'])
            ->willReturn($state);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repository);

        $storage = new DatabaseAlertStateStorage($em);
        $result = $storage->get('existing_rule');

        $this->assertNotNull($result);
        $this->assertEquals('existing_rule', $result->getRuleId());
    }

    public function testGetNonExistentReturnsNull(): void
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturn(null);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repository);

        $storage = new DatabaseAlertStateStorage($em);
        $result = $storage->get('non_existent');

        $this->assertNull($result);
    }

    public function testDelete(): void
    {
        $state = new AlertState('delete_me');

        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturn($state);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repository);
        $em->expects($this->once())->method('remove')->with($state);
        $em->expects($this->once())->method('flush');

        $storage = new DatabaseAlertStateStorage($em);
        $storage->delete('delete_me');
    }

    public function testDeleteNonExistentDoesNothing(): void
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturn(null);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repository);
        $em->expects($this->never())->method('remove');

        $storage = new DatabaseAlertStateStorage($em);
        $storage->delete('non_existent');
    }

    public function testExists(): void
    {
        $state = new AlertState('exists_test');

        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')
            ->willReturnCallback(function ($criteria) use ($state) {
                return 'exists_test' === $criteria['ruleId'] ? $state : null;
            });

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repository);

        $storage = new DatabaseAlertStateStorage($em);

        $this->assertTrue($storage->exists('exists_test'));
        $this->assertFalse($storage->exists('non_existent'));
    }
}
