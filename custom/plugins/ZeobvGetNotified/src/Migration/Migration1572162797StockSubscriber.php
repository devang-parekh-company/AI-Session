<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
use Zeobv\GetNotified\Entity\StockSubscriber\Aggregate\StockSubscriberProductDefinition;
use Zeobv\GetNotified\Entity\StockSubscriber\StockSubscriberDefinition;

class Migration1572162797StockSubscriber extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1572162797;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `' . StockSubscriberDefinition::ENTITY_NAME . '` (
              `id` BINARY(16) NOT NULL,
              `email` VARCHAR(191) NOT NULL,
              `customer_id` BINARY(16) NULL,
              `sales_channel_id` BINARY(16) NOT NULL,
              `sales_channel_domain_id` BINARY(16) NULL,
              `created_at` DATETIME(3) NOT NULL,
              `updated_at` DATETIME(3),
              PRIMARY KEY (`id`),
              CONSTRAINT `fk.zeo_get_notified.customer_id` FOREIGN KEY (`customer_id`)
                REFERENCES `customer` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
              CONSTRAINT `fk.zeo_get_notified.sales_channel_id` FOREIGN KEY (`sales_channel_id`)
                REFERENCES `sales_channel` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
              CONSTRAINT `fk.zeo_get_notified.sales_channel_domain_id` FOREIGN KEY (`sales_channel_domain_id`)
                REFERENCES `sales_channel_domain` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
              ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ');

        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `' . StockSubscriberProductDefinition::ENTITY_NAME . '` (
              `id` BINARY(16) NOT NULL,
              `stock_subscriber_id` BINARY(16) NOT NULL,
              `product_id` BINARY(16) NOT NULL,
              `product_version_id` BINARY(16) NOT NULL,
              `quantity` INT DEFAULT 1,
              `notified` BOOL DEFAULT 0,
              `created_at` DATETIME(3) NOT NULL,
              `updated_at` DATETIME(3),
              PRIMARY KEY (`id`),
              CONSTRAINT `fk.zeo_get_notified.stock_subscriber_id` FOREIGN KEY (`stock_subscriber_id`)
                REFERENCES `' . StockSubscriberDefinition::ENTITY_NAME . '` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
              CONSTRAINT `fk.zeo_get_notified.product_id` FOREIGN KEY (`product_id`, `product_version_id`)
                REFERENCES `product` (`id`, `version_id`) ON DELETE CASCADE ON UPDATE CASCADE
              ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ');
    }

    public function updateDestructive(Connection $connection): void
    {
        // implement update destructive
    }
}
