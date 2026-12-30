<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
use Zeobv\GetNotified\Data\CustomField;

class Migration1698668233CustomFields extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1698668233;
    }

    public function updateDestructive(Connection $connection): void
    {
    }

    public function update(Connection $connection): void
    {
        $set = 'zeobvGetNotified';
        $fields = [
            CustomField::PRODUCT_NEVER_NOTIFY => [
                'type' => CustomField::type(CustomField::PRODUCT_NEVER_NOTIFY),
            ],
            CustomField::PRODUCT_MIN_STOCK_TO_NOTIFY => [
                'type' => CustomField::type(CustomField::PRODUCT_MIN_STOCK_TO_NOTIFY),
            ],
            CustomField::PRODUCT_SUBSCRIBER_COUNT => [
                'type' => CustomField::type(CustomField::PRODUCT_SUBSCRIBER_COUNT),
            ],
        ];

        $connection->executeStatement('
            INSERT IGNORE INTO `custom_field_set` (`id`, `name`, `config`, `active`, `global`)
            VALUES (
                UNHEX("' . md5($set) . '"),
                "zeobvGetNotified",
                \'{"label":"' . $set . '","translated":false}\',
                1,
                1
            )
        ');

        foreach ($fields as $key => $options) {
            $connection->executeStatement('
                INSERT IGNORE INTO `custom_field` (`id`, `name`, `type`, `config`, `active`, `set_id`, `allow_customer_write`)
                VALUES (
                    UNHEX("' . md5($key) . '"),
                    "' . $key . '",
                    "' . $options['type'] . '",
                    \'{"label":"' . $key . '","translated":false}\',
                    1,
                    UNHEX("' . md5($set) . '"),
                    0
                )
            ');
        }
    }
}
