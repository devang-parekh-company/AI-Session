<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Entity\StockSubscriber\Aggregate;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @method void                         add(StockSubscriberProduct $entity)
 * @method void                         set(string $key, StockSubscriberProduct $entity)
 * @method array<StockSubscriberProduct> getIterator()
 * @method array<StockSubscriberProduct> getElements()
 * @method StockSubscriberProduct|null  get(string $key)
 * @method StockSubscriberProduct|null  first()
 * @method StockSubscriberProduct|null  last()
 */
class StockSubscriberProductCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return StockSubscriberProduct::class;
    }
}
