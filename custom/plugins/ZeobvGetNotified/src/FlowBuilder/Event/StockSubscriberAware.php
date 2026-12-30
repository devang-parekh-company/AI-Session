<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\FlowBuilder\Event;

use Shopware\Core\Framework\Event\IsFlowEventAware;

#[IsFlowEventAware]
interface StockSubscriberAware
{
    public const SUBSCRIBER = 'stockSubscriber';

    public const SUBSCRIBER_ID = 'subscriberId';

    public function getSubscriberId(): string;
}
