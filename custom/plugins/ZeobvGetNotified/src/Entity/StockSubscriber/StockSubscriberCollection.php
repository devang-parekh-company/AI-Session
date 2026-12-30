<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Entity\StockSubscriber;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @method void                 add(StockSubscriber $entity)
 * @method void                 set(string $key, StockSubscriber $entity)
 * @method array<StockSubscriber> getIterator()
 * @method array<StockSubscriber> getElements()
 * @method StockSubscriber|null get(string $key)
 * @method StockSubscriber|null first()
 * @method StockSubscriber|null last()
 */
class StockSubscriberCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return StockSubscriber::class;
    }
}
