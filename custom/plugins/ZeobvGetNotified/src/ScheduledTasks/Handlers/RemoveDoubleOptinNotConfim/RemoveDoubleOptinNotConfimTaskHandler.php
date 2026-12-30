<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\ScheduledTasks\Handlers\RemoveDoubleOptinNotConfim;

use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\Common\RepositoryIterator;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Throwable;
use Zeobv\GetNotified\Entity\StockSubscriber\StockSubscriber;
use Zeobv\GetNotified\ScheduledTasks\Tasks\RemoveDoubleOptinNotConfim\RemoveDoubleOptinNotConfimTask;
use Zeobv\GetNotified\Service\StockSubscriptionService;

#[AsMessageHandler(handles: RemoveDoubleOptinNotConfimTask::class)]
class RemoveDoubleOptinNotConfimTaskHandler extends ScheduledTaskHandler
{
    public function __construct(
        private string $environment,
        EntityRepository $scheduledTaskRepository,
        private EntityRepository $salesChannelRepository,
        private StockSubscriptionService $stockSubscriptionService,
        private LoggerInterface $logger,
        private EntityRepository $stockSubscriberRepository
    )
    {
        parent::__construct($scheduledTaskRepository);
    }

    public static function getHandledMessages(): iterable
    {
        return [RemoveDoubleOptinNotConfimTask::class];
    }

    public function run(?OutputInterface $output = null, int $verbosity = OutputInterface::VERBOSITY_QUIET): void
    {
        $context = Context::createDefaultContext();

        try {
            $salesChannelSearchResult = $this->getSalesChannels($context);

            $this->stockSubscriptionService->setLastRunTimestamp();

            if ($salesChannelSearchResult->count() <= 0) {
                $this->output($output, 'No Sales Channels found, aborting...', OutputInterface::VERBOSITY_VERBOSE);

                return;
            }

            /** @var SalesChannelEntity $salesChannelEntity */
            foreach ($salesChannelSearchResult as $salesChannelEntity) {
                if ($this->stockSubscriptionService->doubleOptInEnabled($salesChannelEntity) === false) {
                    continue;
                }
                if ($this->stockSubscriptionService->removeDoubleOptinNotConfirm($salesChannelEntity)) {
                    $this->handleSubscribeRemoveDoubleOptinNotConfirmSalesChannel($salesChannelEntity, $context, $output, $verbosity);
                }
            }
        } catch (Throwable $e) {
            // catch exception - otherwise the task will never be called again
            $this->logOrThrowException($e, $verbosity);
        }

    }


    private function handleSubscribeRemoveDoubleOptinNotConfirmSalesChannel(SalesChannelEntity $salesChannelEntity, Context $context, ?OutputInterface $output, int $verbosity = OutputInterface::VERBOSITY_QUIET): void
    {
        $iterator = $this->getWaitingStockSubscriberProductIterator($salesChannelEntity, $context);
        $result = $iterator->fetch();

        do {
            if ($result === null || $result->count() <= 0) {
                $this->output($output, 'No subscriptions found for Sales Channel, skipping...', OutputInterface::VERBOSITY_VERBOSE);
                $this->output($output, '------', OutputInterface::VERBOSITY_VERBOSE);

                continue;
            }

            $this->processBatch($result->getEntities(), $salesChannelEntity, $context, $output);

            $result = $iterator->fetch();
        } while ($result !== null);

    }

    private function getWaitingStockSubscriberProductIterator(SalesChannelEntity $salesChannelEntity, Context $context): RepositoryIterator
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('doubleOptInAccepted', 0));

        $criteria->addSorting(new FieldSorting('createdAt', FieldSorting::ASCENDING));
        $criteria->setLimit(100);

        return new RepositoryIterator($this->stockSubscriberRepository, $context, $criteria);
    }


    protected function processBatch(EntityCollection $stockSubscribers, SalesChannelEntity $salesChannelEntity, Context $context, ?OutputInterface $output): void
    {
        $hours = $this->stockSubscriptionService->removeDoubleOptinNotConfirmHours($salesChannelEntity);

        /** @var StockSubscriber $stockSubscriber */
        foreach ($stockSubscribers as $stockSubscriber) {
            /** @var \DateTimeImmutable $createdAt */
            $createdAt = $stockSubscriber->getCreatedAt(); // DateTimeImmutable
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

            $thresholdDate = $createdAt->modify("+{$hours} hours");
            if ($now > $thresholdDate) {
                $this->processExpiredSubscription($stockSubscriber, $context, $output);
            }
        }
    }

    private function processExpiredSubscription(StockSubscriber $stockSubscriber, Context $context, ?OutputInterface $output): void
    {
        try {
            $this->stockSubscriberRepository->delete([
                ['id' => $stockSubscriber->getId()],
            ], $context);
        } catch (Throwable $e) {
            $this->output($output, 'No subscriptions found for Sales Channel, skipping...', OutputInterface::VERBOSITY_VERBOSE);
        }
    }

    private function getSalesChannels(Context $context): EntitySearchResult
    {
        return $this->salesChannelRepository->search(new Criteria(), $context);
    }

    private function output(?OutputInterface $output, string $message, int $verbosity = OutputInterface::VERBOSITY_NORMAL, bool $error = false): void
    {
        if ($output === null || $output->getVerbosity() < $verbosity) {
            if ($error) {
                $this->logOrThrowException(new \Exception($message), $verbosity);
            }
            return;
        }

        if (!$error) {
            $output->writeln("<comment>$message</comment>");
        } else {
            $output->writeln("<error>$message</error>");
        }
    }

    protected function logOrThrowException(Throwable $exception, int $verbosity): bool
    {
        if ($this->isTestEnv() && $verbosity >= OutputInterface::VERBOSITY_NORMAL) {
            throw $exception;
        }

        $this->logger->error($exception->getMessage());

        return false;
    }

    private function isTestEnv(): bool
    {
        return $this->environment === 'test' || $this->environment === 'dev';
    }
}
