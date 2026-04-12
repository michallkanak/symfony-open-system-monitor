<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use SymfonyOpenSystemMonitor\Storage\LogStorageInterface;

#[AsCommand(
    name: 'monitor:logs:cleanup',
    description: 'Clean up old monitoring logs'
)]
class LogsCleanupCommand extends Command
{
    public function __construct(
        private LogStorageInterface $logStorage
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'days',
                'd',
                InputOption::VALUE_OPTIONAL,
                'Delete logs older than X days',
                30
            )
            ->addOption(
                'dry-run',
                null,
                InputOption::VALUE_NONE,
                'Show what would be deleted without actually deleting'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $days = (int) $input->getOption('days');
        $dryRun = $input->getOption('dry-run');

        if ($days < 1) {
            $io->error('Days must be at least 1');

            return Command::FAILURE;
        }

        $io->info(sprintf(
            '%s logs older than %d days...',
            $dryRun ? 'Would clean up' : 'Cleaning up',
            $days
        ));

        try {
            if ($dryRun) {
                $io->note('Dry-run mode - no logs will be deleted');
                // In dry-run, we just show the message
                $io->success('Dry-run complete. Use without --dry-run to actually delete.');

                return Command::SUCCESS;
            }

            $deleted = $this->logStorage->cleanup($days);

            $io->success(sprintf('Successfully deleted %d old log entries', $deleted));

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error(sprintf('Failed to cleanup logs: %s', $e->getMessage()));

            return Command::FAILURE;
        }
    }
}
