<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\FlowBuilder\Event;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Event\EventData\EventDataCollection;
use Shopware\Core\Framework\Event\FlowEventAware;
use Symfony\Contracts\EventDispatcher\Event;

class DoubleOptInEvent extends Event implements StockSubscriberAware, FlowEventAware
{
    public const EVENT_NAME = 'subscriber.double-opt-in';

    public function __construct(
        private string $subscriberId
    )
    {
    }

    public function getName(): string
    {
        return self::EVENT_NAME;
    }

    public function getSubscriberId(): string
    {
        return $this->subscriberId;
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
