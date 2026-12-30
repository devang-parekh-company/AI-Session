<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Service;

use Doctrine\DBAL\Connection;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenContainerEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\MultiFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\Aggregate\SalesChannelDomain\SalesChannelDomainEntity;
use Shopware\Core\System\SalesChannel\Context\SalesChannelContextPersister;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Shopware\Core\System\SalesChannel\SalesChannelException;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\MessageBusInterface;
use Zeobv\GetNotified\Data\CustomField;
use Zeobv\GetNotified\Entity\StockSubscriber\Aggregate\StockSubscriberProduct;
use Zeobv\GetNotified\Entity\StockSubscriber\Aggregate\StockSubscriberProductCollection;
use Zeobv\GetNotified\Entity\StockSubscriber\StockSubscriber;
use Zeobv\GetNotified\FlowBuilder\Event\DoubleOptInEvent;
use Zeobv\GetNotified\MessageBus\Message\DoubleOptInMessage;
use Zeobv\GetNotified\MessageBus\Message\ProductSubscriptionsUpdatedMessage;

class StockSubscriptionService
{
    public const ACTION_SUBSCRIPTION_CREATED = 'subscription_created';
    public const ACTION_SUBSCRIPTION_UPDATED = 'subscription_updated';
    public const CURRENCY_ID = 'currencyId';
    public const LANGUAGE_ID = 'languageId';
    public const CUSTOMER_ID = 'customerId';
    public const DOMAIN_ID = 'domainId';
    public const ORIGINAL_CONTEXT = 'originalContext';

    public function __construct(
        private readonly EntityRepository $stockSubscriberRepository,
        private readonly EntityRepository $stockSubscriberProductRepository,
        private readonly Connection $connection,
        private readonly ConfigService $configService,
        private readonly MailService $mailService,
        private readonly MessageBusInterface $messageBus,
        private readonly LanguageChainService $languageChainService,
        private readonly SalesChannelContextPersister $contextPersister,
        private readonly ?EventDispatcherInterface $flowDispatcher = null
    ) {
    }

    public function shouldShowSubscriptionForm(SalesChannelContext $context, bool $isListing = false): bool
    {
        $salesChannel = $context->getSalesChannel();

        if (!$this->isActive($salesChannel)) {
            return false;
        }

        $customerLoggedIn = $context->getCustomer() instanceof CustomerEntity;
        $loginRequired = $this->configService->getHideIfNotLoggedIn($salesChannel->getId());

        if (!$customerLoggedIn && $loginRequired) {
            return false;
        }

        $customerGroupWhiteList = $this->configService->getCustomerGroupWhitelist($salesChannel->getId());
        $currentCustomerGroupId = $context->getCurrentCustomerGroup()->getId();

        if (
            $loginRequired &&
            !empty($customerGroupWhiteList) &&
            !in_array($currentCustomerGroupId, $customerGroupWhiteList)
        ) {
            return false;
        }

        return true;
    }

    public function isActive(SalesChannelEntity $salesChannelEntity): bool
    {
        return $this->configService->getActive($salesChannelEntity);
    }

    public function doubleOptInEnabled(SalesChannelEntity $salesChannelEntity): bool
    {
        return $this->configService->getDoubleOptInEnabled($salesChannelEntity);
    }

    public function useFlowBuilder(?SalesChannelEntity $salesChannelEntity = null): bool
    {
        return $this->configService->getUseFlowBuilder($salesChannelEntity) && $this->flowDispatcher !== null;
    }

    public function setLastRunTimestamp(?SalesChannelEntity $salesChannelEntity = null, bool $clear = false): void
    {
        $this->configService->setLastRunTimestamp($salesChannelEntity, $clear);
    }

    public function getNotificationBatchSize(?SalesChannelEntity $salesChannelEntity = null): int
    {
        return $this->configService->getNotificationBatchSize($salesChannelEntity);
    }

    public function getMinimalStockThresholdForNotification(?SalesChannelEntity $salesChannelEntity = null): int
    {
        return $this->configService->getMinimalStockThresholdForNotification($salesChannelEntity);
    }

    public function getUseAvailableStock(?SalesChannelEntity $salesChannelEntity = null): bool
    {
        return $this->configService->getUseAvailableStock($salesChannelEntity);
    }

    public function getHideStockSubscriptionFormOnListingPage(SalesChannelEntity $salesChannelEntity): bool
    {
        return $this->configService->getHideStockSubscriptionFormOnListingPage($salesChannelEntity);
    }

    public function shouldReplaceHideAddToCartForm(SalesChannelEntity $salesChannelEntity): bool
    {
        return $this->configService->getReplaceAddToCart($salesChannelEntity);
    }

    public function showNotificationBell(SalesChannelEntity $salesChannelEntity): bool
    {
        return $this->configService->getShowNotificationBell($salesChannelEntity);
    }

    public function showTitle(SalesChannelEntity $salesChannelEntity): bool
    {
        return $this->configService->getShowTitle($salesChannelEntity->getId());
    }

    public function getMinimalStockThreshold(SalesChannelEntity $salesChannelEntity): int
    {
        return $this->configService->getMinimalStockThreshold($salesChannelEntity);
    }

    public function getPreferredProductStock(ProductEntity $product, SalesChannelEntity $salesChannelEntity): int
    {
        return $this->configService->getUseAvailableStock($salesChannelEntity)
            ? intval($product->getAvailableStock())
            : $product->getStock();
    }

    public function getDisableQuantityField(SalesChannelEntity $salesChannelEntity): bool
    {
        return $this->configService->getDisableQuantityField($salesChannelEntity);
    }

    public function getShowPrivacyStatement(SalesChannelEntity $salesChannelEntity): bool
    {
        return $this->configService->getShowPrivacyStatement($salesChannelEntity->getId());
    }

    public function removeDoubleOptinNotConfirm(SalesChannelEntity $salesChannelEntity): bool
    {
        return $this->configService->getRemoveDoubleOptinNotConfirm($salesChannelEntity);
    }
    public function removeDoubleOptinNotConfirmHours(SalesChannelEntity $salesChannelEntity): int
    {
        return $this->configService->getRemoveDoubleOptinNotConfirmHours($salesChannelEntity);
    }

    public function canShowFormForProductOnCloseout(ProductEntity $productEntity, SalesChannelEntity $salesChannelEntity): bool
    {
        switch ($this->configService->getBackordersDeniedPresentation($salesChannelEntity)) {
            case ConfigService::BACKORDERS_DENIED_PRESENTATION_ALWAYS:
                return true;
            case ConfigService::BACKORDERS_DENIED_PRESENTATION_NEVER:
                return !$productEntity->getIsCloseout();
            case ConfigService::BACKORDERS_DENIED_PRESENTATION_EXCLUSIVE:
                return $productEntity->getIsCloseout();
        }

        // FALLBACK ON OLD CONFIGURATIONS
        return !$productEntity->getIsCloseout() || !$this->configService->getHideStockSubscriptionFormOnClearanceSale($salesChannelEntity);
    }

    public function subscribeToProducts(
        Request $request,
        string $email,
        array $products,
        SalesChannelDomainEntity $salesChannelDomain,
        SalesChannelContext $salesChannelContext,
        ?CustomerEntity $customer = null
    ): string {
        $newSubscription = false;
        $stockSubscriber = $this->getSubscriberByEmail($email, $salesChannelDomain->getId(), $salesChannelContext->getContext());
        $data = [];

        if ($stockSubscriber instanceof StockSubscriber) {
            $triggerDoubleOptIn = $stockSubscriber->getDoubleOptInAccepted() !== true;
            $id = $stockSubscriber->getId();
            $data['customerId'] = !empty($customer) ? $customer->getId() : null;

            if ($stockSubscriber->getProducts()) {
                $products = $this->mergeStockSubscriberProductsWithProducts($stockSubscriber->getProducts(), $products);
            }
        } else {
            $languageIdChain = $this->buildLanguageIdChain($request, $salesChannelContext);

            $triggerDoubleOptIn = true;
            $id = Uuid::randomHex();
            $data['email'] = $email;
            $data['customerId'] = !empty($customer) ? $customer->getId() : null;
            $data['salesChannelId'] = $salesChannelContext->getSalesChannelId();
            $data['salesChannelDomainId'] = $salesChannelDomain->getId();
            $data['languageIdChain'] = $languageIdChain;
        }

        $products = array_map(static function ($product) use ($id, &$newSubscription) {
            $product['stockSubscriberId'] = $id;

            if (!array_key_exists('id', $product)) {
                $newSubscription = true;
                $product['id'] = Uuid::randomHex();
            }

            return $product;
        }, $products);

        $data['id'] = $id;
        $data['products'] = array_values($products);

        $this->stockSubscriberRepository->upsert([$data], $salesChannelContext->getContext());

        if ($triggerDoubleOptIn && $this->configService->getDoubleOptInEnabled($salesChannelContext->getSalesChannel())) {
            if (
                $this->flowDispatcher
                && $this->configService->getUseFlowBuilderForDoubleOptIn(
                    $salesChannelContext->getSalesChannel()
                )
            ) {
                $this->flowDispatcher->dispatch(new DoubleOptInEvent($id));
            } else {
                $this->messageBus->dispatch(new DoubleOptInMessage($id));
            }
        }

        return $newSubscription ? self::ACTION_SUBSCRIPTION_CREATED : self::ACTION_SUBSCRIPTION_UPDATED;
    }

    public function shouldNotifySubscriber(StockSubscriberProduct $stockSubscriberProduct): bool
    {
        $product = $stockSubscriberProduct->getProduct();
        $salesChannel = $stockSubscriberProduct->getStockSubscriber()->getSalesChannel();
        $subscriber = $stockSubscriberProduct->getStockSubscriber();

        if ($this->doubleOptInEnabled($salesChannel) && !$subscriber->getDoubleOptInAccepted()) {
            return false;
        }

        # For backwards compatibility, if e-mail is invalid we mark the subscription as notified
        if (filter_var($subscriber->getEmail(), FILTER_VALIDATE_EMAIL) === false) {
            $this->markNotified($stockSubscriberProduct, Context::createDefaultContext());
            return false;
        }

        $minStockThreshold = $product->getCustomFields()[CustomField::PRODUCT_MIN_STOCK_TO_NOTIFY] ?? 0;

        return $this->getPreferredProductStock($product, $salesChannel) >= $stockSubscriberProduct->getQuantity()
            && $this->getPreferredProductStock($product, $salesChannel) >= $this->getMinimalStockThreshold($salesChannel)
            && $this->getPreferredProductStock($product, $salesChannel) >= $minStockThreshold;
    }

    public function notifySubscriber(StockSubscriberProduct $stockSubscriberProduct, Context $context, ?string $mailTemplateId = null): bool
    {
        if (!$this->shouldNotifySubscriber($stockSubscriberProduct)) {
            return false;
        }

        $product = $stockSubscriberProduct->getProduct();

        if ($product !== null) {
            // Save number of times notifications were sent for this product to a custom field
            $zeobvGetNotifiedNotificationsSent = !empty($product->getCustomFields()['zeobvGetNotifiedNotificationsSent'])
                ? intval($product->getCustomFields()['zeobvGetNotifiedNotificationsSent']) + 1
                : 1;

            $this->connection->executeStatement(
                'UPDATE product_translation
                SET custom_fields = JSON_SET(custom_fields, "$.zeobvGetNotifiedNotificationsSent", :number)
                WHERE product_id = :id
                AND product_version_id = :versionId
                AND language_id = :languageId',
                [
                    'id' => Uuid::fromHexToBytes($product->getId()),
                    'versionId' => Uuid::fromHexToBytes($product->getVersionId()),
                    'languageId' => Uuid::fromHexToBytes($context->getLanguageId()),
                    'number' => $zeobvGetNotifiedNotificationsSent,
                ]
            );
        }

        $result = $this->mailService->sendBackInStockNotification($stockSubscriberProduct, $context, $mailTemplateId);

        if (empty($result)) {
            return false;
        }

        $entityWrittenEvent = $this->markNotified($stockSubscriberProduct, $context);

        return empty($entityWrittenEvent->getErrors());
    }

    public function markNotified(StockSubscriberProduct $stockSubscriberProduct, Context $context): EntityWrittenContainerEvent
    {
        $entityWrittenEvent = $this->stockSubscriberRepository->update([
            [
                'id' => $stockSubscriberProduct->getStockSubscriber()->getId(),
                'products' => [
                    [
                        'id' => $stockSubscriberProduct->getId(),
                        'notified' => true,
                    ],
                ],
            ],
        ], $context);

        if (!empty($entityWrittenEvent->getErrors())) {
            return $entityWrittenEvent;
        }

        if (
            !$this->configService->getAutoRemoveOnNotified(
                $stockSubscriberProduct->getStockSubscriber()->getSalesChannel()
            )
        ) {
            return $entityWrittenEvent;
        }

        /** @var StockSubscriber $stockSubscriber */
        $stockSubscriber = $this->stockSubscriberRepository->search(
            (new Criteria([$stockSubscriberProduct->getStockSubscriber()->getId()]))->addAssociation('products'),
            $context
        )->first();

        $notifiedProducts = $stockSubscriber->getProducts()->filterByProperty('notified', true);

        # Check if all notifications have been sent for subscribed products and remove the subscriber if so
        if ($stockSubscriber->getProducts()->count() === $notifiedProducts->count()) {
            $this->stockSubscriberProductRepository->delete(array_values(array_map(static function ($id) {
                return ['id' => $id];
            }, $notifiedProducts->getIds())), $context);

            $this->stockSubscriberRepository->delete([
                ['id' => $stockSubscriber->getId()],
            ], $context);
        } else {
            # Remove the notified products from the subscriber
            $this->stockSubscriberProductRepository->delete(array_values(array_map(static function ($id) {
                return ['id' => $id];
            }, $notifiedProducts->getIds())), $context);
        }

        $this->messageBus->dispatch(
            new ProductSubscriptionsUpdatedMessage(
                $stockSubscriberProduct->getProductId(),
                $stockSubscriberProduct->getStockSubscriber()->getSalesChannelId(),
                $stockSubscriberProduct->getStockSubscriberId()
            )
        );

        return $entityWrittenEvent;
    }

    protected function mergeStockSubscriberProductsWithProducts(
        StockSubscriberProductCollection $stockSubscriberProductCollection,
        array $products
    ): array {
        foreach ($stockSubscriberProductCollection->getElements() as $stockSubscriberProduct) {
            # If product id is being resubscribed to add the product ID and set notified to false
            if (array_key_exists($stockSubscriberProduct->getProductId(), $products)) {
                $products[$stockSubscriberProduct->getProductId()]['id'] = $stockSubscriberProduct->getId();
                $products[$stockSubscriberProduct->getProductId()]['notified'] = false;
            } else {
                # else just add the product to the list for update
                $products[$stockSubscriberProduct->getProductId()] = [
                    'id' => $stockSubscriberProduct->getId(),
                    'productId' => $stockSubscriberProduct->getProductId(),
                    'quantity' => $stockSubscriberProduct->getQuantity(),
                    'notified' => $stockSubscriberProduct->isNotified(),
                ];
            }
        }

        return $products;
    }

    private function getSubscriberByEmail(string $email, string $salesChannelDomainId, Context $context): ?StockSubscriber
    {
        $criteria = new Criteria();
        $criteria->addAssociation('products');
        $criteria->addAssociation('salesChannel');
        $criteria->addAssociation('customer');
        $criteria->addFilter(
            new MultiFilter(MultiFilter::CONNECTION_AND, [
                new EqualsFilter('email', $email),
                new EqualsFilter('salesChannelDomainId', $salesChannelDomainId),
            ])
        );

        /** @var StockSubscriber|null $subscriber */
        $subscriber = $this->stockSubscriberRepository->search($criteria, $context)->first();

        return $subscriber;
    }

    private function buildLanguageIdChain(Request $request, SalesChannelContext $salesChannelContext): array
    {
        $sql = '
        # context-factory::base-context

        SELECT
          sales_channel.id as sales_channel_id,
          sales_channel.language_id as sales_channel_default_language_id,
          sales_channel.currency_id as sales_channel_currency_id,
          currency.factor as sales_channel_currency_factor,
          GROUP_CONCAT(LOWER(HEX(sales_channel_language.language_id))) as sales_channel_language_ids
        FROM sales_channel
            INNER JOIN currency
                ON sales_channel.currency_id = currency.id
            LEFT JOIN sales_channel_language
                ON sales_channel_language.sales_channel_id = sales_channel.id
        WHERE sales_channel.id = :id
        GROUP BY sales_channel.id, sales_channel.language_id, sales_channel.currency_id, currency.factor';

        $data = $this->connection->fetchAssociative($sql, [
            'id' => Uuid::fromHexToBytes($salesChannelContext->getSalesChannelId()),
        ]);
        if ($data === false) {
            throw SalesChannelException::noContextData($salesChannelContext->getSalesChannelId());
        }

        $parameters = $request->attributes->get('sw-sales-channel-context');
        $token = $parameters->getToken();
        $session = $this->contextPersister->load($token, $parameters->getSalesChannelId());

        if ($parameters->getLanguageId() !== null) {
            $session[self::LANGUAGE_ID] = $parameters->getLanguageId();
        }

        if ($parameters->getCurrencyId() !== null && !\array_key_exists(self::CURRENCY_ID, $session)) {
            $session[self::CURRENCY_ID] = $parameters->getCurrencyId();
        }

        if ($parameters->getDomainId() !== null) {
            $session[self::DOMAIN_ID] = $parameters->getDomainId();
        }

        if ($parameters->getContext() !== null) {
            $session[self::ORIGINAL_CONTEXT] = $parameters->getContext();
        }

        if ($parameters->getCustomerId() !== null) {
            $session[self::CUSTOMER_ID] = $parameters->getCustomerId();
        }

        // explode all available languages for the provided sales channel
        $languageIds = $data['sales_channel_language_ids'] ? explode(',', (string) $data['sales_channel_language_ids']) : [];
        $languageIds = array_keys(array_flip($languageIds));

        // check which language should be used in the current request (request header set, or context already contains a language - stored in `sales_channel_api_context`)
        $defaultLanguageId = Uuid::fromBytesToHex($data['sales_channel_default_language_id']);

        return $this->languageChainService->buildLanguageChain($session, $defaultLanguageId, $languageIds);
    }
}
