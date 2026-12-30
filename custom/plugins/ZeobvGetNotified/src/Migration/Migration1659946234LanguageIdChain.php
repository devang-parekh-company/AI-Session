<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1659946234LanguageIdChain extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1659946234;
    }

    public function updateDestructive(Connection $connection): void
    {
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            'ALTER TABLE `zeo_stock_subscriber` ADD COLUMN `language_id_chain` JSON NULL AFTER `sales_channel_domain_id`;'
        );
    }
}
