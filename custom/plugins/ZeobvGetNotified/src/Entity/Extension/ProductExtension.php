<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Entity\Extension;

use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityExtension;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Zeobv\GetNotified\Entity\StockSubscriber\Aggregate\StockSubscriberProductDefinition;
use Zeobv\GetNotified\Entity\StockSubscriber\StockSubscriberDefinition;
use Zeobv\GetNotified\Entity\WaitlistSubscriber\WaitlistSubscriberDefinition;

class ProductExtension extends EntityExtension
{
    public function extendFields(FieldCollection $collection): void
    {
        $collection->add(
            new ManyToManyAssociationField(
                'zeobvStockSubscribers',
                StockSubscriberDefinition::class,
                StockSubscriberProductDefinition::class,
                'product_id',
                'stock_subscriber_id'
            )
        );
        $collection->add(
            new OneToManyAssociationField('zeobvWaitlistSubscribers', WaitlistSubscriberDefinition::class, 'product_id')
        );
    }

    public function getDefinitionClass(): string
    {
        return ProductDefinition::class;
    }

    public function getEntityName(): string
    {
        return ProductDefinition::ENTITY_NAME;
    }
}
