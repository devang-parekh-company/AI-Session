<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Entity\StockSubscriber;

use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\System\SalesChannel\Aggregate\SalesChannelDomain\SalesChannelDomainEntity;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Zeobv\GetNotified\Entity\StockSubscriber\Aggregate\StockSubscriberProductCollection;

class StockSubscriber extends Entity
{
    use EntityIdTrait;

    protected string $email;

    protected ?string $customerId = null;

    protected ?CustomerEntity $customer = null;

    protected string $salesChannelId;

    protected SalesChannelEntity $salesChannel;

    protected string $salesChannelDomainId;

    protected array $languageIdChain = [];

    protected bool $doubleOptInAccepted;

    protected SalesChannelDomainEntity $salesChannelDomain;

    protected StockSubscriberProductCollection $products;

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getCustomerId(): ?string
    {
        return $this->customerId;
    }

    public function setCustomerId(string $customerId): void
    {
        $this->customerId = $customerId;
    }

    public function getCustomer(): ?CustomerEntity
    {
        return $this->customer;
    }

    public function setCustomer(CustomerEntity $customer): void
    {
        $this->customer = $customer;
    }

    public function getSalesChannelId(): string
    {
        return $this->salesChannelId;
    }

    public function setSalesChannelId(string $salesChannelId): void
    {
        $this->salesChannelId = $salesChannelId;
    }

    public function getSalesChannel(): ?SalesChannelEntity
    {
        return $this->salesChannel;
    }

    public function setSalesChannel(SalesChannelEntity $salesChannel): void
    {
        $this->salesChannel = $salesChannel;
    }

    public function getSalesChannelDomainId(): string
    {
        return $this->salesChannelDomainId;
    }

    public function setSalesChannelDomainId(string $salesChannelDomainId): void
    {
        $this->salesChannelDomainId = $salesChannelDomainId;
    }

    public function getSalesChannelDomain(): ?SalesChannelDomainEntity
    {
        return $this->salesChannelDomain;
    }

    public function getLanguageIdChain(): array
    {
        return $this->languageIdChain ?? [];
    }

    public function setLanguageIdChain(array $languageIdChain): void
    {
        $this->languageIdChain = $languageIdChain;
    }

    public function setSalesChannelDomain(SalesChannelDomainEntity $salesChannelDomain): void
    {
        $this->salesChannelDomain = $salesChannelDomain;
    }

    public function getDoubleOptInAccepted(): bool
    {
        return $this->doubleOptInAccepted;
    }

    public function setDoubleOptInAccepted(bool $doubleOptInAccepted): void
    {
        $this->doubleOptInAccepted = $doubleOptInAccepted;
    }

    public function getProducts(): ?StockSubscriberProductCollection
    {
        return $this->products;
    }

    public function setProducts(StockSubscriberProductCollection $products): void
    {
        $this->products = $products;
    }
}
