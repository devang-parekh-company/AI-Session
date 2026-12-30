<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\FlowBuilder\Action;

use Shopware\Core\Content\Flow\Dispatching\Action\FlowAction;
use Shopware\Core\Content\Flow\Dispatching\StorableFlow;
use Symfony\Component\Messenger\MessageBusInterface;
use Zeobv\GetNotified\FlowBuilder\Event\StockSubscriberAware;
use Zeobv\GetNotified\MessageBus\Message\DoubleOptInMessage;
use Zeobv\GetNotified\Service\StockSubscriptionService;

class DoubleOptInAction extends FlowAction
{
    public function __construct(
        private StockSubscriptionService $stockSubscriptionService,
        private MessageBusInterface $messageBus
    ) {
    }

    public static function getName(): string
    {
        return 'zeobv-get-notified.action.send.double-opt-in';
    }

    public function requirements(): array
    {
        return [StockSubscriberAware::class];
    }

    public function handleFlow(StorableFlow $flow): void
    {
        $stockSubscriber = $flow->getData(StockSubscriberAware::SUBSCRIBER);

        $this->messageBus->dispatch(new DoubleOptInMessage($stockSubscriber->getId(), $flow->getConfig()));
    }
}
