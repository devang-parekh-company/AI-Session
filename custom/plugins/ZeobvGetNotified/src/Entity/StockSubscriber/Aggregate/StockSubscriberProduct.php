<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Entity\StockSubscriber\Aggregate;

use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Zeobv\GetNotified\Entity\StockSubscriber\StockSubscriber;

class StockSubscriberProduct extends Entity
{
    use EntityIdTrait;

    protected string $stockSubscriberId;

    protected string $productId;

    protected int $quantity;

    protected bool $notified;

    protected ?StockSubscriber $stockSubscriber = null;

    protected ?ProductEntity $product = null;

    public function getStockSubscriberId(): string
    {
        return $this->stockSubscriberId;
    }

    public function setStockSubscriberId(string $stockSubscriberId): void
    {
        $this->stockSubscriberId = $stockSubscriberId;
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function setProductId(string $productId): void
    {
        $this->productId = $productId;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): void
    {
        $this->quantity = $quantity;
    }

    public function isNotified(): bool
    {
        return $this->notified;
    }

    public function setNotified(bool $notified): void
    {
        $this->notified = $notified;
    }

    public function getStockSubscriber(): ?StockSubscriber
    {
        return $this->stockSubscriber;
    }

    public function setStockSubscriber(StockSubscriber $stockSubscriber): void
    {
        $this->stockSubscriber = $stockSubscriber;
    }

    public function getProduct(): ?ProductEntity
    {
        return $this->product;
    }

    public function setProduct(ProductEntity $product): void
    {
        $this->product = $product;
    }
}
