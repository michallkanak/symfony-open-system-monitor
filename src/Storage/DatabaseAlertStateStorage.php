<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Storage;

use Doctrine\ORM\EntityManagerInterface;
use SymfonyOpenSystemMonitor\Entity\AlertState;

class DatabaseAlertStateStorage implements AlertStateStorageInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    public function get(string $ruleId): ?AlertState
    {
        return $this->entityManager
            ->getRepository(AlertState::class)
            ->findOneBy(['ruleId' => $ruleId]);
    }

    public function save(AlertState $state): void
    {
        $this->entityManager->persist($state);
        $this->entityManager->flush();
    }

    public function delete(string $ruleId): void
    {
        $state = $this->get($ruleId);
        if (null !== $state) {
            $this->entityManager->remove($state);
            $this->entityManager->flush();
        }
    }

    public function exists(string $ruleId): bool
    {
        return null !== $this->get($ruleId);
    }
}
