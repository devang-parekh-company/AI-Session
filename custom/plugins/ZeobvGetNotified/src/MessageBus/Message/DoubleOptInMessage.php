<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\MessageBus\Message;

use Shopware\Core\Framework\MessageQueue\AsyncMessageInterface;

class DoubleOptInMessage implements AsyncMessageInterface
{
    public function __construct(
        private string $stockSubscriberId,
        private array $config = []
    ) {
    }

    public function getStockSubscriberId(): string
    {
        return $this->stockSubscriberId;
    }

    public function getConfig(): array
    {
        return $this->config;
    }
}
