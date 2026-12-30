<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Entity\StockSubscriber;

use Shopware\Core\Checkout\Customer\CustomerDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\CreatedAtField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\UpdatedAtField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\SalesChannel\Aggregate\SalesChannelDomain\SalesChannelDomainDefinition;
use Shopware\Core\System\SalesChannel\SalesChannelDefinition;
use Zeobv\GetNotified\Entity\StockSubscriber\Aggregate\StockSubscriberProductDefinition;

class StockSubscriberDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'zeo_stock_subscriber';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getCollectionClass(): string
    {
        return StockSubscriberCollection::class;
    }

    public function getEntityClass(): string
    {
        return StockSubscriber::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),
            (new StringField('email', 'email')),
            (new FkField('customer_id', 'customerId', CustomerDefinition::class)),
            (new FkField('sales_channel_id', 'salesChannelId', SalesChannelDefinition::class)),
            (new FkField('sales_channel_domain_id', 'salesChannelDomainId', SalesChannelDomainDefinition::class)),
            (new JsonField('language_id_chain', 'languageIdChain')),
            (new BoolField('double_opt_in_accepted', 'doubleOptInAccepted')),
            (new CreatedAtField()),
            (new UpdatedAtField()),
            (new OneToOneAssociationField('customer', 'customer_id', 'id', CustomerDefinition::class)),
            (new OneToOneAssociationField('salesChannel', 'sales_channel_id', 'id', SalesChannelDefinition::class)),
            (new OneToOneAssociationField('salesChannelDomain', 'sales_channel_domain_id', 'id', SalesChannelDomainDefinition::class)),
            (new OneToManyAssociationField('products', StockSubscriberProductDefinition::class, 'stock_subscriber_id')),
        ]);
    }
}
