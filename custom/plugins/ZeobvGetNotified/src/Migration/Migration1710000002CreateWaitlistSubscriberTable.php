<?php declare(strict_types=1);

namespace Zeobv\GetNotified\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1710000002CreateWaitlistSubscriberTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1710000002;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement("CREATE TABLE IF NOT EXISTS `zeo_waitlist_subscriber` (
            `id` BINARY(16) NOT NULL,
            `product_id` BINARY(16) NOT NULL,
            `product_version_id` BINARY(16) NOT NULL,
            `email` VARCHAR(255) NOT NULL,
            `status` VARCHAR(255) NOT NULL,
            `sales_channel_id` BINARY(16) NULL,
            `language` VARCHAR(255) NULL,
            `created_at` DATETIME(3) NOT NULL,
            `updated_at` DATETIME(3) NULL,
            PRIMARY KEY (`id`),
            KEY `fk_zeo_waitlist_product` (`product_id`,`product_version_id`),
            KEY `fk_zeo_waitlist_channel` (`sales_channel_id`),
            CONSTRAINT `fk_zeo_waitlist_product` FOREIGN KEY (`product_id`,`product_version_id`) REFERENCES `product` (`id`,`version_id`) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT `fk_zeo_waitlist_channel` FOREIGN KEY (`sales_channel_id`) REFERENCES `sales_channel` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }

    public function updateDestructive(Connection $connection): void
    {
        $connection->executeStatement('DROP TABLE IF EXISTS `zeo_waitlist_subscriber`');
    }
}
