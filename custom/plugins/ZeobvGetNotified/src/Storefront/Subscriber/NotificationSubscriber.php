<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Storefront\Subscriber;

use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Api\Context\SalesChannelApiSource;
use Shopware\Core\Framework\DataAbstractionLayer\EntityWriteResult;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Zeobv\GetNotified\MessageBus\Message\ProductSubscriptionsUpdatedMessage;
use Zeobv\GetNotified\Service\ConfigService;
use Zeobv\GetNotified\Service\MailService;

class NotificationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private ConfigService $configService,
        private MailService $mailService,
        private LoggerInterface $logger,
        private MessageBusInterface $messageBus
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'zeo_stock_subscriber_product.written' => 'onNewStockSubscriber',
        ];
    }

    public function onNewStockSubscriber(EntityWrittenEvent $event): void
    {
        if (!$this->isValidSalesChannelSource($event)) {
            return;
        }

        /** @var SalesChannelApiSource $source */
        $source = $event->getContext()->getSource();
        $scId = $source->getSalesChannelId();

        $mailOnNewSub = $this->configService->getReceiveNotificationEmailOnNewSubscription($scId);
        $notificationEmail = $this->configService->getNotificationEmail($scId);

        foreach ($event->getWriteResults() as $writeResult) {
            $this->processWriteResult($writeResult, $scId, $mailOnNewSub, $notificationEmail, $event);
        }
    }

    private function isValidSalesChannelSource(EntityWrittenEvent $event): bool
    {
        return $event->getContext()->getSource() instanceof SalesChannelApiSource;
    }

    private function processWriteResult(
        EntityWriteResult $writeResult,
        string $scId,
        bool $mailOnNewSub,
        ?string $notificationEmail,
        EntityWrittenEvent $event
    ): void {
        if ($writeResult->getOperation() !== EntityWriteResult::OPERATION_INSERT) {
            return;
        }

        $payload = $writeResult->getPayload();
        if (!$this->isValidPayload($payload)) {
            return;
        }

        $this->dispatchProductUpdateMessage($payload, $scId);
        $this->sendNotificationEmail($mailOnNewSub, $notificationEmail, $payload, $event);
    }

    private function isValidPayload(mixed $payload): bool
    {
        return is_array($payload) && key_exists('stockSubscriberId', $payload);
    }

    private function dispatchProductUpdateMessage(array $payload, string $scId): void
    {
        if (key_exists('productId', $payload)) {
            $this->messageBus->dispatch(
                new ProductSubscriptionsUpdatedMessage(
                    $payload['productId'],
                    $scId,
                    $payload['stockSubscriberId']
                )
            );
        }
    }

    private function sendNotificationEmail(
        bool $mailOnNewSub,
        ?string $notificationEmail,
        array $payload,
        EntityWrittenEvent $event
    ): void {
        if (!$mailOnNewSub || empty($notificationEmail)) {
            return;
        }

        try {
            $this->mailService->sendNewSubscriptionMail($notificationEmail, $payload, $event->getContext());
        } catch (\Throwable $e) {
            $this->logger->critical($e->getMessage(), ['trace' => $e->getTrace()]);
        }
    }
}
