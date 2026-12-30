<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\FlowBuilder\Subscriber;

use Shopware\Core\Framework\Event\BusinessEventCollector;
use Shopware\Core\Framework\Event\BusinessEventCollectorEvent;
use Shopware\Core\Framework\Event\BusinessEventCollectorResponse;
use Shopware\Core\Framework\Event\ProductAware;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Zeobv\GetNotified\FlowBuilder\Event\DoubleOptInEvent;
use Zeobv\GetNotified\FlowBuilder\Event\ProductBackInStockEvent;
use Zeobv\GetNotified\FlowBuilder\Event\StockSubscriberAware;

class BusinessEventCollectorSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private BusinessEventCollector $businessEventCollector
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            BusinessEventCollectorEvent::NAME => ['onAddEvent', 1000],
        ];
    }

    public function onAddEvent(BusinessEventCollectorEvent $event): void
    {
        $collection = $event->getCollection();

        $this->setEventsInCollection($collection);
        $this->setAwareDefinitions($collection);
    }

    protected function setEventsInCollection(BusinessEventCollectorResponse $collection): void
    {
        $definition = $this->businessEventCollector->define(ProductBackInStockEvent::class);

        $collection->set(
            $definition->getName(),
            $definition
        );

        $definition = $this->businessEventCollector->define(DoubleOptInEvent::class);

        $collection->set(
            $definition->getName(),
            $definition
        );
    }

    protected function setAwareDefinitions(BusinessEventCollectorResponse $collection): void
    {
        foreach ($collection->getElements() as $definition) {
            if ($definition->getName() === ProductBackInStockEvent::EVENT_NAME) {
                $definition->addAware(ProductAware::class);
            }

            if ($definition->getName() === DoubleOptInEvent::EVENT_NAME) {
                $definition->addAware(StockSubscriberAware::class);
            }
        }
    }
}
