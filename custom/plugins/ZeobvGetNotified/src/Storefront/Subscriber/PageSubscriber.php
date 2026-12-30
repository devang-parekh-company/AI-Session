<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Storefront\Subscriber;

use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelEntityLoadedEvent;
use Shopware\Storefront\Page\Navigation\NavigationPageLoadedEvent;
use Shopware\Storefront\Page\Product\ProductPageLoadedEvent;
use Shopware\Storefront\Page\Search\SearchPageLoadedEvent;
use Shopware\Storefront\Page\Wishlist\WishlistPageLoadedEvent;
use Swag\CmsExtensions\Storefront\Pagelet\Quickview\QuickviewPageletLoadedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Zeobv\GetNotified\Service\StockSubscriptionService;
use Zeobv\GetNotified\Service\WaitlistConfigService;
use Zeobv\GetNotified\Struct\GetNotifiedConfigBuilder;

class PageSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private StockSubscriptionService $stockSubscriptionService,
        private WaitlistConfigService $waitlistConfigService
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        $subscribedEvents = [
            'sales_channel.product.loaded' => 'onProductsLoaded',
            ProductPageLoadedEvent::class => 'onProductPageLoaded',
            NavigationPageLoadedEvent::class => 'onListingPageLoaded',
            WishlistPageLoadedEvent::class => 'onListingPageLoaded',
            SearchPageLoadedEvent::class => 'onListingPageLoaded',
        ];

        # Compatibility check for SwagCmsExtensions quickview pagelet
        if (class_exists(QuickviewPageletLoadedEvent::class)) {
            $subscribedEvents = array_merge($subscribedEvents, [
                QuickviewPageletLoadedEvent::class => 'onQuickviewPageletLoaded',
            ]);
        }

        return $subscribedEvents;
    }

    /**
     * Add notification form config information for product listings
     * such as Navigation, Search pages and product sliders
     */
    public function onProductsLoaded(SalesChannelEntityLoadedEvent $event): void
    {
        $salesChannelContext = $event->getSalesChannelContext();
        $shouldShowSubscription = $this->stockSubscriptionService->shouldShowSubscriptionForm($salesChannelContext, true);

        /** @var SalesChannelProductEntity $product */
        foreach ($event->getEntities() as $product) {
            if (in_array('is-download', $product->getStates())) {
                continue;
            }

            $this->addPreLaunchExtension($product, $salesChannelContext->getSalesChannelId(), true);

            if ($shouldShowSubscription) {
                $this->addStockNotificationExtension($product, $salesChannelContext);
            }
        }
    }

    /**
     * @param NavigationPageLoadedEvent|SearchPageLoadedEvent $event
     */
    public function onListingPageLoaded($event): void
    {
        $hideForm = $this->stockSubscriptionService->getHideStockSubscriptionFormOnListingPage(
            $event->getSalesChannelContext()->getSalesChannel()
        );

        $event->getSalesChannelContext()->addExtension('zeobvGetNotifiedEnabled', new ArrayStruct(['enabled' => !$hideForm]));
    }

    public function onProductPageLoaded(ProductPageLoadedEvent $event): void
    {
        $salesChannelContext = $event->getSalesChannelContext();
        $product = $event->getPage()->getProduct();
        
        $this->addPreLaunchExtension($product, $salesChannelContext->getSalesChannelId(), true);

        if ($this->shouldAddStockNotification($product, $salesChannelContext, false)) {
            $this->addStockNotificationExtension($product, $salesChannelContext);
        }
    }

    public function onQuickviewPageletLoaded(QuickviewPageletLoadedEvent $event): void
    {
        $salesChannelContext = $event->getSalesChannelContext();
        $product = $event->getPagelet()->getProduct();

        if ($this->shouldAddStockNotification($product, $salesChannelContext, false)) {
            $this->addStockNotificationExtension($product, $salesChannelContext);
        }

        $this->addPreLaunchExtension($product, $salesChannelContext->getSalesChannelId());
    }

    private function shouldAddStockNotification(SalesChannelProductEntity $product, mixed $salesChannelContext, bool $isListing): bool
    {
        if (!$this->stockSubscriptionService->shouldShowSubscriptionForm($salesChannelContext, $isListing)) {
            return false;
        }

        if (in_array('is-download', $product->getStates())) {
            return false;
        }

        if ($product->hasExtension('zeobvGetNotifiedConfig')) {
            return false;
        }

        return true;
    }

    private function addStockNotificationExtension(SalesChannelProductEntity $product, mixed $salesChannelContext): void
    {
        $product->addExtension(
            'zeobvGetNotifiedConfig',
            (new GetNotifiedConfigBuilder(
                $this->stockSubscriptionService,
                $salesChannelContext,
                $product
            ))->build()
        );
    }

    private function addPreLaunchExtension(SalesChannelProductEntity $product, string $salesChannelId, bool $includeButton = false): void
    {
        if (!$this->shouldShowPreLaunch($product, $salesChannelId)) {
            return;
        }

        $customFields = $product->getCustomFields() ?? [];
        $expectedDate = $customFields['zeobvPreLaunchExpectedDate'] ?? null;

        $extensionData = [
            'show' => true,
            'comingSoonLabel' => $this->waitlistConfigService->getComingSoonLabel(),
            'expectedDate' => $this->shouldShowExpectedDate($expectedDate) ? $expectedDate : null,
            'buttonLabel' => $this->waitlistConfigService->getButtonLabel(),
            'confirmationMessage' => $this->waitlistConfigService->getConfirmationMessage()
        ];

        $product->addExtension('preLaunchConfig', new ArrayStruct($extensionData));
    }

    private function shouldShowPreLaunch(SalesChannelProductEntity $product, string $salesChannelId): bool
    {
        if (!$this->waitlistConfigService->isEnabled($salesChannelId)) {
            return false;
        }
    
        $customFields = $product->getCustomFields() ?? [];
        return $customFields['zeobvPreLaunchEnabled'] ?? false;
    }

    private function shouldShowExpectedDate(?string $expectedDate): bool
    {
        if (!$expectedDate) {
            return false;
        }

        $expectedDateTime = new \DateTime($expectedDate);
        $now = new \DateTime();
        return $expectedDateTime > $now;
    }
}
