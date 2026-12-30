<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\ScheduledTasks\Handlers\StockSubscriber;

use Psr\Log\LoggerInterface;
use Shopware\Core\Checkout\Cart\CartRuleLoader;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\Common\RepositoryIterator;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\MultiFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\Aggregate\SalesChannelDomain\SalesChannelDomainEntity;
use Shopware\Core\System\SalesChannel\Context\CachedSalesChannelContextFactory;
use Shopware\Core\System\SalesChannel\Context\SalesChannelContextService;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Throwable;
use Zeobv\GetNotified\Entity\StockSubscriber\Aggregate\StockSubscriberProduct;
use Zeobv\GetNotified\ScheduledTasks\Tasks\StockSubscriber\NotificationTask;
use Zeobv\GetNotified\Service\StockSubscriptionService;

#[AsMessageHandler(handles: NotificationTask::class)]
class NotificationTaskHandler extends ScheduledTaskHandler
{
    public function __construct(
        private string $environment,
        EntityRepository $scheduledTaskRepository,
        private EntityRepository $salesChannelRepository,
        private SalesChannelRepository $productRepository,
        private EntityRepository $stockSubscriberProductRepository,
        private StockSubscriptionService $stockSubscriptionService,
        private CachedSalesChannelContextFactory $salesChannelContextFactory,
        private CartRuleLoader $cartRuleLoader,
        private LoggerInterface $logger
    ) {
        parent::__construct($scheduledTaskRepository);
    }

    public static function getHandledMessages(): iterable
    {
        return [NotificationTask::class];
    }

    /**
     * Gets all waiting Stock subscriptions, checks for each if the subscriber should be notified and notifies the
     * subscriber
     *
     * @throws Throwable
     */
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
                if ($this->stockSubscriptionService->useFlowBuilder($salesChannelEntity)) {
                    $this->output($output, 'Using Flow Builder for Sales Channel, aborting...', OutputInterface::VERBOSITY_VERBOSE);
                    continue;
                }

                $this->handleStockNotificationsForSalesChannel($salesChannelEntity, $context, $output, $verbosity);
            }
        } catch (Throwable $e) {
            // catch exception - otherwise the task will never be called again
            $this->logOrThrowException($e, $verbosity);
        }
    }

    protected function processBatch(EntityCollection $stockSubscriberProducts, SalesChannelEntity $salesChannelEntity, Context $context, ?OutputInterface $output, int $alreadyProcessedInRun = 0): array
    {
        $totalNotified = 0;
        $failedToNotify = 0;

        $notificationBatchSize = $this->stockSubscriptionService->getNotificationBatchSize(
            $salesChannelEntity
        );

        // Remaining budget for THIS run, not just this page - $alreadyProcessedInRun carries
        // the notify/fail count already spent on earlier pages of the same scheduled-task run.
        $remainingBudget = max(0, $notificationBatchSize - $alreadyProcessedInRun);

        /** @var StockSubscriberProduct $stockSubscriberProduct */
        foreach ($stockSubscriberProducts as $stockSubscriberProduct) {
            // Checked before each attempt (previously only after a successful notify, never
            // after a failure) so a run dominated by failed notifications still stops at the
            // configured budget instead of grinding through the entire page/backlog.
            if ($failedToNotify + $totalNotified >= $remainingBudget) {
                break;
            }

            try {
                # Load the SalesChannelProductEntity for the ProductEntity to get Sales Channel specific content like translations and visibility
                $product = $this->loadProduct($stockSubscriberProduct);

                # If the related product isn't visible on the given Sales Channel we skip it
                if ($product === null) {
                    $this->output($output, "Product {$stockSubscriberProduct->getProductId()} is not visible for Sales Channel. Skipping notification for {$stockSubscriberProduct->getStockSubscriber()->getEmail()}", OutputInterface::VERBOSITY_VERY_VERBOSE);

                    continue;
                }

                $stockSubscriberProduct->setProduct($product);

                if (!$this->stockSubscriptionService->shouldNotifySubscriber($stockSubscriberProduct)) {
                    continue;
                }

                $notified = $this->stockSubscriptionService->notifySubscriber($stockSubscriberProduct, $context);

                if (!$notified) {
                    $failedToNotify++;

                    $this->output($output, "Failed to notify subscriber {$stockSubscriberProduct->getStockSubscriber()->getEmail()}", OutputInterface::VERBOSITY_VERY_VERBOSE, true);
                    $this->output($output, "Product ID: {$stockSubscriberProduct->getProductId()}", OutputInterface::VERBOSITY_VERY_VERBOSE, true);

                    continue;
                }

                $totalNotified++;

                $this->output($output, "{$stockSubscriberProduct->getProductId()} is back in stock, notified {$stockSubscriberProduct->getStockSubscriber()->getEmail()}.", OutputInterface::VERBOSITY_VERY_VERBOSE);
            } catch (Throwable $e) {
                $this->output($output, $e->getMessage(), OutputInterface::VERBOSITY_NORMAL, true);
            }
        }

        return [
            'totalNotified' => $totalNotified,
            'failedToNotify' => $failedToNotify,
        ];
    }

    protected function loadProduct(StockSubscriberProduct $stockSubscriberProduct): ?SalesChannelProductEntity
    {
        $stockSubscriber = $stockSubscriberProduct->getStockSubscriber();
        $criteria = new Criteria([$stockSubscriberProduct->getProductId()]);
        $criteria->addAssociations(['cover.media', 'options.group', 'variation']);

        /** @var SalesChannelProductEntity|null $product */
        $product = $this->productRepository->search(
            $criteria,
            $this->getSalesChannelContext($stockSubscriber->getSalesChannelDomain(), $stockSubscriber->getCustomer())
        )->getEntities()->first();

        if ($product === null) {
            return null;
        }

        foreach ($product->getTranslated() as $key => $value) {
            $method = 'set' . ucfirst($key);

            if (!is_string($value) || !method_exists($product, $method)) {
                continue;
            }

            $product->$method($value);
        }

        return $product;
    }

    protected function getSalesChannelContext(SalesChannelDomainEntity $salesChannelDomain, ?CustomerEntity $customer = null): SalesChannelContext
    {
        $salesChannel = $salesChannelDomain->getSalesChannel();

        $options = [
            SalesChannelContextService::CURRENCY_ID => $salesChannelDomain->getCurrencyId(),
            SalesChannelContextService::LANGUAGE_ID => $salesChannelDomain->getLanguageId(),
            SalesChannelContextService::CUSTOMER_ID => $customer ? $customer->getId() : null,
            SalesChannelContextService::CUSTOMER_GROUP_ID => $customer ? $customer->getGroup() : $salesChannel->getCustomerGroupId(),
            SalesChannelContextService::VERSION_ID => $salesChannel->getVersionId(),
        ];

        $token = Uuid::randomHex();
        $salesChannelContext = $this->salesChannelContextFactory->create(Uuid::randomHex(), $salesChannelDomain->getSalesChannelId(), $options);

        $this->cartRuleLoader->loadByToken($salesChannelContext, $token);

        return $salesChannelContext;
    }

    protected function logOrThrowException(Throwable $exception, int $verbosity): bool
    {
        if ($this->isTestEnv() && $verbosity >= OutputInterface::VERBOSITY_NORMAL) {
            throw $exception;
        }

        $this->logger->error($exception->getMessage());

        return false;
    }

    private function handleStockNotificationsForSalesChannel(SalesChannelEntity $salesChannelEntity, Context $context, ?OutputInterface $output, int $verbosity = OutputInterface::VERBOSITY_QUIET): void
    {
        $this->stockSubscriptionService->setLastRunTimestamp($salesChannelEntity, true);

        $this->output($output, "Processing subscriptions for Sales Channel: {$salesChannelEntity->getName()}", OutputInterface::VERBOSITY_VERBOSE);

        if (!$this->stockSubscriptionService->isActive($salesChannelEntity)) {
            $this->output($output, 'Notifications disabled for Sales Channel, skipping...', OutputInterface::VERBOSITY_VERBOSE);
            return;
        }

        $this->stockSubscriptionService->setLastRunTimestamp($salesChannelEntity);

        $iterator = $this->getWaitingStockSubscriberProductIterator($salesChannelEntity, $context);
        $notificationBatchSize = $this->stockSubscriptionService->getNotificationBatchSize($salesChannelEntity);

        $result = $iterator->fetch();
        $totalProcessedInRun = 0;

        do {
            if ($result === null || $result->count() <= 0) {
                $this->output($output, 'No subscriptions found for Sales Channel, skipping...', OutputInterface::VERBOSITY_VERBOSE);
                $this->output($output, '------', OutputInterface::VERBOSITY_VERBOSE);

                continue;
            }

            $batchResult = $this->processBatch($result->getEntities(), $salesChannelEntity, $context, $output, $totalProcessedInRun);
            $totalProcessedInRun += $batchResult['totalNotified'] + $batchResult['failedToNotify'];

            if ($verbosity >= OutputInterface::VERBOSITY_VERBOSE) {
                $skipped = $result->count() - ($batchResult['totalNotified'] + $batchResult['failedToNotify']);
                $this->output($output, "Total notified: {$batchResult['totalNotified']}", OutputInterface::VERBOSITY_VERBOSE);
                $this->output($output, "Total failed: {$batchResult['failedToNotify']}", OutputInterface::VERBOSITY_VERBOSE, $batchResult['failedToNotify'] > 0);
                $this->output($output, "Total skipped: $skipped", OutputInterface::VERBOSITY_VERBOSE);
                $this->output($output, '------', OutputInterface::VERBOSITY_VERBOSE);
            }

            // Stop fetching further pages once this run's budget is spent, instead of walking
            // the entire waiting-subscription backlog on every run.
            if ($totalProcessedInRun >= $notificationBatchSize) {
                $this->output($output, "Notification batch size ({$notificationBatchSize}) reached for Sales Channel, remaining subscriptions will be processed on the next run.", OutputInterface::VERBOSITY_VERBOSE);
                $this->output($output, '------', OutputInterface::VERBOSITY_VERBOSE);

                break;
            }

            $result = $iterator->fetch();
        } while ($result !== null);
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

    private function getWaitingStockSubscriberProductIterator(SalesChannelEntity $salesChannelEntity, Context $context): RepositoryIterator
    {
        $useAvailableStock = $this->stockSubscriptionService->getUseAvailableStock($salesChannelEntity);
        $minStockRequirement = $this->stockSubscriptionService->getMinimalStockThresholdForNotification(
            $salesChannelEntity
        );

        $criteria = new Criteria();
        $criteria->addAssociations([
            'stockSubscriber.salesChannelDomain.salesChannel',
            'stockSubscriber.customer.salutation',
        ]);

        if ($this->stockSubscriptionService->doubleOptInEnabled($salesChannelEntity)) {
            $criteria->addFilter(new EqualsFilter('stockSubscriber.doubleOptInAccepted', 1));
        }

        $criteria->addFilter(
            new MultiFilter(MultiFilter::CONNECTION_AND, [
                new EqualsFilter('notified', false),
                new EqualsFilter('stockSubscriber.salesChannelId', $salesChannelEntity->getId()),
                new RangeFilter(
                    $useAvailableStock ? 'product.availableStock' : 'product.stock',
                    [
                        RangeFilter::GTE => $minStockRequirement,
                    ]
                ),
            ])
        );

        $criteria->addSorting(new FieldSorting('createdAt', FieldSorting::ASCENDING));
        $criteria->setLimit(100);

        return new RepositoryIterator($this->stockSubscriberProductRepository, $context, $criteria);
    }

    private function getSalesChannels(Context $context): EntitySearchResult
    {
        return $this->salesChannelRepository->search(new Criteria(), $context);
    }

    private function isTestEnv(): bool
    {
        return $this->environment === 'test' || $this->environment === 'dev';
    }
}
