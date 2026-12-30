<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
use Zeobv\GetNotified\Entity\StockSubscriber\Aggregate\StockSubscriberProductDefinition;

class Migration1710000001FixProductForeignKey extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1710000001;
    }

    public function update(Connection $connection): void
    {
        // Check and drop any existing foreign key on product_id
        $constraints = $connection->fetchAllAssociative('
            SELECT CONSTRAINT_NAME 
            FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = ? 
            AND COLUMN_NAME = "product_id" 
            AND REFERENCED_TABLE_NAME IS NOT NULL
        ', [StockSubscriberProductDefinition::ENTITY_NAME]);
        
        foreach ($constraints as $constraint) {
            $connection->executeStatement('
                ALTER TABLE `' . StockSubscriberProductDefinition::ENTITY_NAME . '` 
                DROP FOREIGN KEY `' . $constraint['CONSTRAINT_NAME'] . '`
            ');
        }

        // Drop any existing indexes on product_id to avoid duplicate key errors
        $indexes = $connection->fetchAllAssociative('
            SELECT INDEX_NAME 
            FROM INFORMATION_SCHEMA.STATISTICS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = ? 
            AND COLUMN_NAME = "product_id" 
            AND INDEX_NAME != "PRIMARY"
        ', [StockSubscriberProductDefinition::ENTITY_NAME]);
        
        foreach ($indexes as $index) {
            $connection->executeStatement('
                ALTER TABLE `' . StockSubscriberProductDefinition::ENTITY_NAME . '` 
                DROP INDEX `' . $index['INDEX_NAME'] . '`
            ');
        }

        // Add the product_version_id column if it doesn't exist
        $columnExists = $connection->fetchOne('
            SELECT COUNT(*) 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = ? 
            AND COLUMN_NAME = "product_version_id"
        ', [StockSubscriberProductDefinition::ENTITY_NAME]);
        
        if (!$columnExists) {
            $connection->executeStatement('
                ALTER TABLE `' . StockSubscriberProductDefinition::ENTITY_NAME . '` 
                ADD COLUMN `product_version_id` BINARY(16) NULL
            ');
        }

        // Update existing records with live version IDs
        $connection->executeStatement('
            UPDATE `' . StockSubscriberProductDefinition::ENTITY_NAME . '` ssp
            JOIN `product` p ON ssp.product_id = p.id
            SET ssp.product_version_id = p.version_id
            WHERE ssp.product_version_id IS NULL
        ');

        // Add the correct foreign key constraint with composite key
        $connection->executeStatement('
            ALTER TABLE `' . StockSubscriberProductDefinition::ENTITY_NAME . '` 
            ADD CONSTRAINT `fk.zeo_get_notified.product_id` FOREIGN KEY (`product_id`, `product_version_id`)
            REFERENCES `product` (`id`, `version_id`) ON DELETE CASCADE ON UPDATE CASCADE
        ');
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}