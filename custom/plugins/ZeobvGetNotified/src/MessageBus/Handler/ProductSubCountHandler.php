<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\MessageBus\Handler;

use Doctrine\DBAL\Connection;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Zeobv\GetNotified\Data\CustomField;
use Zeobv\GetNotified\MessageBus\Message\ProductSubscriptionsUpdatedMessage;

#[AsMessageHandler(handles: ProductSubscriptionsUpdatedMessage::class)]
class ProductSubCountHandler
{
    public function __construct(
        private EntityRepository $productRepository,
        private Connection $connection
    ) {
    }

    public function __invoke(ProductSubscriptionsUpdatedMessage $message): void
    {
        $criteria = new Criteria();
        $criteria->setIds([$message->getProductId()]);
        $criteria->addAssociation('zeobvStockSubscribers');

        /** @var ProductEntity|null */
        $product = $this->productRepository->search($criteria, $this->getContext())->first();

        if ($product === null) {
            return;
        }

        /** @var \Countable|null */
        $stockSubscribers = $product->getExtension('zeobvStockSubscribers');

        $customFields = $product->getCustomFields();

        $customFields[CustomField::PRODUCT_SUBSCRIBER_COUNT] = $stockSubscribers !== null
            ? count($stockSubscribers)
            : 0;

        $product->setCustomFields($customFields);

        $this->connection->executeStatement(
            'UPDATE product_translation 
            SET custom_fields = :customFields 
            WHERE product_id = :id
            AND product_version_id = :versionId
            AND language_id = :languageId',
            [
                'id' => Uuid::fromHexToBytes($product->getId()),
                'versionId' => Uuid::fromHexToBytes($product->getVersionId()),
                'languageId' => Uuid::fromHexToBytes($this->getContext()->getLanguageId()),
                'customFields' => json_encode($product->getCustomFields()),
            ]
        );
    }

    private function getContext(): Context
    {
        return Context::createDefaultContext();
    }
}
