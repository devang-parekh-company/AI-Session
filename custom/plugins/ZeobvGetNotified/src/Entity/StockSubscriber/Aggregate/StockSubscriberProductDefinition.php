<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Entity\StockSubscriber\Aggregate;

use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\CreatedAtField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ReferenceVersionField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\UpdatedAtField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Zeobv\GetNotified\Entity\StockSubscriber\StockSubscriberDefinition;

class StockSubscriberProductDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'zeo_stock_subscriber_product';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getCollectionClass(): string
    {
        return StockSubscriberProductCollection::class;
    }

    public function getEntityClass(): string
    {
        return StockSubscriberProduct::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),
            (new FkField('stock_subscriber_id', 'stockSubscriberId', StockSubscriberDefinition::class)),
            (new FkField('product_id', 'productId', ProductDefinition::class)),
            (new ReferenceVersionField(ProductDefinition::class))->addFlags(new Required()),
            (new IntField('quantity', 'quantity')),
            (new BoolField('notified', 'notified')),
            (new CreatedAtField()),
            (new UpdatedAtField()),
            (new ManyToOneAssociationField('stockSubscriber', 'stock_subscriber_id', StockSubscriberDefinition::class, 'id')),
            (new OneToOneAssociationField('product', 'product_id', 'id', ProductDefinition::class)),
        ]);
    }
}
