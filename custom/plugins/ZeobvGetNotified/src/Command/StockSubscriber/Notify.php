<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Command\StockSubscriber;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Zeobv\GetNotified\ScheduledTasks\Handlers\StockSubscriber\NotificationTaskHandler;

class Notify extends Command
{
    public function __construct(
        protected NotificationTaskHandler $taskHandler,
        ?string $name = null
    ) {
        $this->taskHandler = $taskHandler;

        parent::__construct($name);
    }

    protected function configure(): void
    {
        $this->setName('zeo:stock-subscriber:notify');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $verbosity = $output->getVerbosity();
        if ($verbosity >= OutputInterface::VERBOSITY_VERBOSE) {
            $output->writeln('<comment>Running ZeobvGetNotified StockSubscriber NotificationTask...</comment>');
        }

        try {
            $this->taskHandler->run($output, $verbosity);

            if ($verbosity >= OutputInterface::VERBOSITY_VERBOSE) {
                $output->writeln('<info>ZeobvGetNotified StockSubscriber NotificationTask finished.</info>');
            }

            return 0;
        } catch (\Throwable $e) {
            if ($verbosity >= OutputInterface::VERBOSITY_NORMAL) {
                $output->writeln('<error>ZeobvGetNotified StockSubscriber NotificationTask failed.</error>');
                $output->writeln('<error>' . $e->getMessage() . '</error>');
            }

            return 1;
        }
    }
}
