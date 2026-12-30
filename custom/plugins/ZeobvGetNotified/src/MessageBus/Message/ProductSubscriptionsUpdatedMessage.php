<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\MessageBus\Message;

use Shopware\Core\Framework\MessageQueue\AsyncMessageInterface;

class ProductSubscriptionsUpdatedMessage implements AsyncMessageInterface
{
    public function __construct(
        private string $productId,
        private string $salesChannelId,
        private string $subscriberId
    ) {
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function getSalesChannelId(): string
    {
        return $this->salesChannelId;
    }

    public function getSubscriberId(): string
    {
        return $this->subscriberId;
    }
}
