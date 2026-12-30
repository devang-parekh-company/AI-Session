<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\FlowBuilder\Event;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Event\EventData\EventDataCollection;
use Shopware\Core\Framework\Event\FlowEventAware;
use Shopware\Core\Framework\Event\ProductAware;
use Symfony\Contracts\EventDispatcher\Event;

class ProductBackInStockEvent extends Event implements ProductAware, FlowEventAware
{
    public const EVENT_NAME = 'product.back-in-stock';

    public function __construct(
        private string $productId
    ) {
    }

    public function getName(): string
    {
        return self::EVENT_NAME;
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public static function getAvailableData(): EventDataCollection
    {
        return new EventDataCollection();
    }

    public function getContext(): Context
    {
        return Context::createDefaultContext();
    }
}
