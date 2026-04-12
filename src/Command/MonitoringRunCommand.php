<?php

declare(strict_types=1);

namespace SymfonyOpenSystemMonitor\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use SymfonyOpenSystemMonitor\Core\RuleEngine\RuleEngine;

#[AsCommand(
    name: 'monitor:run',
    description: 'Execute monitoring rules'
)]
class MonitoringRunCommand extends Command
{
    public function __construct(
        private RuleEngine $ruleEngine
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Run without sending notifications');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $dryRun = $input->getOption('dry-run');

        if ($dryRun) {
            $io->note('Running in dry-run mode - no notifications will be sent');
        }

        $io->info('Starting monitoring run...');

        try {
            $results = $this->ruleEngine->executeAllDueRules();

            if (empty($results)) {
                $io->comment('No rules were due to run at this time');

                return Command::SUCCESS;
            }

            $successCount = 0;
            $failureCount = 0;

            foreach ($results as $name => $result) {
                if ($result->isSuccess()) {
                    ++$successCount;
                    if ($output->isVerbose()) {
                        $io->success(sprintf('[%s] %s', $name, $result->getMessage()));
                    }
                } else {
                    ++$failureCount;
                    $io->error(sprintf('[%s] %s', $name, $result->getMessage()));
                }
            }

            $io->writeln('');
            $io->writeln(sprintf(
                'Executed %d rule(s): %d success, %d failure',
                count($results),
                $successCount,
                $failureCount
            ));

            if ($failureCount > 0) {
                $io->warning(sprintf('%d rule(s) failed', $failureCount));
            } else {
                $io->success('All rules executed successfully');
            }

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error(sprintf('Monitoring run failed: %s', $e->getMessage()));

            if ($output->isVerbose()) {
                $io->writeln($e->getTraceAsString());
            }

            return Command::FAILURE;
        }
    }
}
