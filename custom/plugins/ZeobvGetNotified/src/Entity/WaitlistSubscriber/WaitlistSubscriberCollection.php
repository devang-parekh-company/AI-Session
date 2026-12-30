<?php declare(strict_types=1);

namespace Zeobv\GetNotified\Entity\WaitlistSubscriber;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<WaitlistSubscriberEntity>
 *
 * @method void                           add(WaitlistSubscriberEntity $entity)
 * @method void                           set(string $key, WaitlistSubscriberEntity $entity)
 * @method WaitlistSubscriberEntity[]    getIterator()
 * @method WaitlistSubscriberEntity[]    getElements()
 * @method WaitlistSubscriberEntity|null get(string $key)
 * @method WaitlistSubscriberEntity|null first()
 * @method WaitlistSubscriberEntity|null last()
 */
class WaitlistSubscriberCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return WaitlistSubscriberEntity::class;
    }
}
