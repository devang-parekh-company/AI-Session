<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\FlowBuilder\Action;

use Psr\Log\LoggerInterface;
use Shopware\Core\Checkout\Cart\CartRuleLoader;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Content\Flow\Dispatching\Action\FlowAction;
use Shopware\Core\Content\Flow\Dispatching\StorableFlow;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Event\ProductAware;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\Aggregate\SalesChannelDomain\SalesChannelDomainEntity;
use Shopware\Core\System\SalesChannel\Context\CachedSalesChannelContextFactory;
use Shopware\Core\System\SalesChannel\Context\SalesChannelContextService;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\Lock\LockFactory;
use Zeobv\GetNotified\Entity\StockSubscriber\Aggregate\StockSubscriberProduct;
use Zeobv\GetNotified\Entity\StockSubscriber\StockSubscriber;
use Zeobv\GetNotified\Service\StockSubscriptionService;

class NotificationAction extends FlowAction
{
    public function __construct(
        private readonly StockSubscriptionService $stockSubscriptionService,
        private readonly EntityRepository $stockSubscriberRepository,
        private readonly SalesChannelRepository $salesChannelProductRepository,
        private readonly CachedSalesChannelContextFactory $salesChannelContextFactory,
        private readonly CartRuleLoader $cartRuleLoader,
        private readonly LoggerInterface $logger,
        private LockFactory $lockFactory
    )
    {
    }

    public static function getName(): string
    {
        return 'zeobv-get-notified.action.send.notification';
    }

    public function requirements(): array
    {
        return [ProductAware::class];
    }

    public function handleFlow(StorableFlow $flow): void
    {
        /** @var ProductEntity|null $product */
        $product = $flow->getData(ProductAware::PRODUCT);

        if ($product === null) {
            throw new \RuntimeException('Product not found in flow data');
        }

        $stockSubscribers = $this->resolveStockSubscribersForProduct(
            $product->getId(),
            $flow->getContext()
        );

        if ($stockSubscribers->count() < 1) {
            $this->logger->debug('No stock subscribers found for product with id ' . $product->getId());
            return;
        }

        /** @var StockSubscriber $stockSubscriber */
        foreach ($stockSubscribers as $stockSubscriber) {
            $subscriberId = $stockSubscriber->getId();
            $lock = $this->lockFactory->createLock('subscriber_' . $subscriberId, 600, false);

            if (!$lock->acquire()) {
                // If the lock is already acquired, skip sending the notification
                continue;
            }

            try {
                $this->processStockSubscriber(
                    $stockSubscriber,
                    $product,
                    $flow->getContext(),
                    $flow->getConfig()['mailTemplateId'] ?? null
                );
            } finally {
                $lock->release();
            }
        }
    }

    private function processStockSubscriber(StockSubscriber $stockSubscriber, ProductEntity $product, Context $context, ?string $mailTemplateId = null): void
    {
        $stockSubscriberProduct = $stockSubscriber->getProducts()->filterByProperty(
            'productId',
            $product->getId()
        )->first();

        if (!$stockSubscriberProduct instanceof StockSubscriberProduct) {
            $this->logger->debug(
                'StockSubscriberProduct not found for StockSubscriber with id ' . $stockSubscriber->getId()
            );
            return;
        }

        if ($stockSubscriberProduct->isNotified()) {
            return;
        }

        // Set stock subscriber since we need it in the mail service
        $stockSubscriberProduct->setStockSubscriber($stockSubscriber);

        $salesChannelContext = $this->buildSalesChannelContext(
            $stockSubscriber->getSalesChannelDomain(),
            $stockSubscriber->getCustomer()
        );

        $salesChannelProduct = $this->loadSalesChannelProduct($product->getId(), $salesChannelContext);
        if ($salesChannelProduct !== null) {
            $stockSubscriberProduct->setProduct($salesChannelProduct);
        }

        $this->stockSubscriptionService->notifySubscriber(
            $stockSubscriberProduct,
            $context,
            $mailTemplateId
        );
    }

    private function resolveStockSubscribersForProduct(string $productId, Context $context): EntitySearchResult
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('products.productId', $productId));
        $criteria->addAssociations(['products.product', 'salesChannelDomain.salesChannel']);

        return $this->stockSubscriberRepository->search($criteria, $context);
    }

    private function loadSalesChannelProduct(string $productId, SalesChannelContext $salesChannelContext): ?SalesChannelProductEntity
    {
        $criteria = new Criteria();
        $criteria->setIds([$productId]);
        $criteria->addAssociations(['cover.media', 'options.group', 'variation']);

        /** @var SalesChannelProductEntity|null $product */
        $product = $this->salesChannelProductRepository->search(
            $criteria,
            $salesChannelContext
        )->first();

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

    private function buildSalesChannelContext(SalesChannelDomainEntity $salesChannelDomain, ?CustomerEntity $customer = null): SalesChannelContext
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
}
