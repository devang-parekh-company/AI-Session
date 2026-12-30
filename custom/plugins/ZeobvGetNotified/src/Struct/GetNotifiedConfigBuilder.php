<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Struct;

use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Zeobv\GetNotified\Data\CustomField;
use Zeobv\GetNotified\Service\StockSubscriptionService;

class GetNotifiedConfigBuilder
{
    public function __construct(
        private StockSubscriptionService $stockSubscriptionService,
        private SalesChannelContext $salesChannelContext,
        private ProductEntity $product
    ) {
    }

    public function build(): GetNotifiedConfig
    {
        $salesChannelEntity = $this->salesChannelContext->getSalesChannel();

        return new GetNotifiedConfig(
            $this->stockSubscriptionService->shouldReplaceHideAddToCartForm($salesChannelEntity),
            is_null($this->salesChannelContext->getCustomer()),
            !$this->stockSubscriptionService->getDisableQuantityField($salesChannelEntity),
            $this->showNotificationFormForProduct($this->product, $salesChannelEntity),
            $this->stockSubscriptionService->getShowPrivacyStatement($salesChannelEntity),
            $this->stockSubscriptionService->canShowFormForProductOnCloseout($this->product, $salesChannelEntity),
            $this->stockSubscriptionService->showNotificationBell($salesChannelEntity),
            $this->stockSubscriptionService->showTitle($salesChannelEntity)
        );
    }

    protected function showNotificationFormForProduct(ProductEntity $product, SalesChannelEntity $salesChannelEntity): bool
    {
        if (!$this->stockSubscriptionService->canShowFormForProductOnCloseout($product, $salesChannelEntity)) {
            return false;
        }

        if (!$this->isStockBelowThreshold($product, $salesChannelEntity)) {
            return false;
        }

        return !$this->isNeverNotifyEnabled($product);
    }

    private function isStockBelowThreshold(ProductEntity $product, SalesChannelEntity $salesChannelEntity): bool
    {
        $currentStock = $this->stockSubscriptionService->getPreferredProductStock($product, $salesChannelEntity);
        $minimalStockThreshold = $this->stockSubscriptionService->getMinimalStockThreshold($salesChannelEntity);
        $minPurchase = $product->getMinPurchase() !== null ? $product->getMinPurchase() - 1 : 0;

        return $currentStock <= max($minimalStockThreshold, $minPurchase);
    }

    private function isNeverNotifyEnabled(ProductEntity $product): bool
    {
        $translated = $product->getTranslated();
        $customFields = array_key_exists('customFields', $translated) ? $translated['customFields'] : $product->getCustomFields();
        $neverNotifyKey = CustomField::PRODUCT_NEVER_NOTIFY;

        if (!key_exists($neverNotifyKey, $customFields)) {
            return false;
        }

        $value = $customFields[$neverNotifyKey];
        return $value === '1' || $value === 1 || $value === true || $value === 'true';
    }
}
