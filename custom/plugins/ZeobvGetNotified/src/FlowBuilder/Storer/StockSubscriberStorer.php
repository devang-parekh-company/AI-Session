<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\FlowBuilder\Storer;

use Shopware\Core\Content\Flow\Dispatching\StorableFlow;
use Shopware\Core\Content\Flow\Dispatching\Storer\FlowStorer;
use Shopware\Core\Content\Flow\Events\BeforeLoadStorableFlowDataEvent;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Event\FlowEventAware;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Zeobv\GetNotified\Entity\StockSubscriber\StockSubscriber;
use Zeobv\GetNotified\Entity\StockSubscriber\StockSubscriberDefinition;
use Zeobv\GetNotified\FlowBuilder\Event\StockSubscriberAware;

class StockSubscriberStorer extends FlowStorer
{
    /**
     * @internal
     */
    public function __construct(
        private readonly EntityRepository $stockSubscriberRepository,
        private readonly EventDispatcherInterface $dispatcher
    ) {
    }

    public function store(FlowEventAware $event, array $stored): array
    {
        if (!$event instanceof StockSubscriberAware || isset($stored[StockSubscriberAware::SUBSCRIBER_ID])) {
            return $stored;
        }

        $stored[StockSubscriberAware::SUBSCRIBER_ID] = $event->getSubscriberId();

        return $stored;
    }

    public function restore(StorableFlow $storable): void
    {
        if (!$storable->hasStore(StockSubscriberAware::SUBSCRIBER_ID)) {
            return;
        }

        $storable->lazy(
            StockSubscriberAware::SUBSCRIBER,
            $this->lazyLoad(...)
        );
    }

    private function lazyLoad(StorableFlow $storableFlow): ?StockSubscriber
    {
        $id = $storableFlow->getStore(StockSubscriberAware::SUBSCRIBER_ID);
        if ($id === null) {
            return null;
        }

        $criteria = new Criteria([$id]);

        return $this->loadSubscriber($criteria, $storableFlow->getContext(), $id);
    }

    private function loadSubscriber(Criteria $criteria, Context $context, string $id): ?StockSubscriber
    {
        $context->setConsiderInheritance(true);

        $event = new BeforeLoadStorableFlowDataEvent(
            StockSubscriberDefinition::ENTITY_NAME,
            $criteria,
            $context,
        );

        $this->dispatcher->dispatch($event, $event->getName());

        /** @var StockSubscriber|null $stockSubscriber */
        $stockSubscriber = $this->stockSubscriberRepository->search($criteria, $context)->get($id);

        return $stockSubscriber;
    }
}
