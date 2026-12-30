<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Migration;

use Shopware\Core\Defaults;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1710000000DataMigration extends MigrationStep
{
    private const BATCH_SIZE = 200;
    private const FETCH_SIZE = 500;

    public function getCreationTimestamp(): int
    {
        return 1710000000;
    }

    public function update(Connection $connection): void
    {
        if (
            !$this->tableExists($connection, 'custom_entity_diztech_notification_subscriber') ||
            !$this->tableExists($connection, 'custom_entity_diztech_back_in_stock_subscription')
        ) {
            return;
        }

        $offset = 0;
        while ($subscribers = $this->fetchSubscriberBatch($connection, $offset)) {
            $subscriberSalesChannelMap = $this->createSubscriberSalesChannelMap($connection, $subscribers);
            if ($subscriberSalesChannelMap === []) {
                $offset += self::FETCH_SIZE;
                continue;
            }

            [$subscriberMap, $subscriberBatch] = $this->prepareSubscriberData($subscribers, $subscriberSalesChannelMap);
            if ($subscriberBatch !== []) {
                $this->migrateSubscribers($connection, $subscriberBatch);
                $this->migrateSubscriptionsForSubscribers($connection, $subscriberMap);
            }

            $offset += self::FETCH_SIZE;
        }
    }

    private function tableExists(Connection $connection, string $tableName): bool
    {
        $schemaManager = $connection->createSchemaManager();
        return $schemaManager->tablesExist([$tableName]);
    }

    private function fetchSubscriberBatch(Connection $connection, int $offset): array
    {
        return $connection->fetchAllAssociative(
            'SELECT DISTINCT dns.*, c.email
        FROM custom_entity_diztech_notification_subscriber dns
        INNER JOIN custom_entity_diztech_back_in_stock_subscription bis ON dns.id = bis.subscriber_id
        LEFT JOIN customer c ON dns.customer_id = c.id
        WHERE dns.endpoint_type = "email"
        LIMIT ? OFFSET ?',
            [
                self::FETCH_SIZE,  // Changed from named parameter to positional parameter
                $offset,          // Changed from named parameter to positional parameter
            ],
            [
                \PDO::PARAM_INT,  // Add parameter types
                \PDO::PARAM_INT,
            ],
        );
    }

    private function createSubscriberSalesChannelMap(Connection $connection, array $subscribers): array
    {
        if (empty($subscribers)) {
            return [];
        }

        $subscriptionData = $connection->fetchAllAssociative(
            'SELECT 
                bis.subscriber_id,
                bis.store_id,
                bis.language_code,
                scd.id as domain_id,
                scd.language_id
            FROM custom_entity_diztech_back_in_stock_subscription bis
            LEFT JOIN sales_channel_domain scd ON bis.store_id = HEX(scd.sales_channel_id)
            LEFT JOIN language lang ON scd.language_id = lang.id
            LEFT JOIN locale loc ON lang.locale_id = loc.id AND bis.language_code = loc.code
            WHERE bis.subscriber_id IN (:subscriber_ids)
            GROUP BY bis.subscriber_id',
            ['subscriber_ids' => array_column($subscribers, 'id')],
            ['subscriber_ids' => Connection::PARAM_STR_ARRAY],
        );

        $subscriberSalesChannelMap = [];
        foreach ($subscriptionData as $data) {
            if ($data['store_id'] && $data['domain_id']) {
                $subscriberSalesChannelMap[$data['subscriber_id']] = [
                    'sales_channel_id' => $data['store_id'],
                    'domain_id' => $data['domain_id'],
                    'language_id' => $data['language_id'],
                ];
            }
        }

        return $subscriberSalesChannelMap;
    }

    private function migrateSubscriptionsForSubscribers(Connection $connection, array $subscriberMap): void
    {
        $offset = 0;
        while ($subscriptionBatch = $this->fetchSubscriptionBatch($connection, array_keys($subscriberMap), $offset)) {
            $preparedBatch = $this->prepareSubscriptionBatch($subscriptionBatch, $subscriberMap);
            if (!empty($preparedBatch)) {
                $this->migrateSubscriptions($connection, $preparedBatch);
            }
            $offset += self::FETCH_SIZE;
        }
    }

    private function fetchSubscriptionBatch(Connection $connection, array $subscriberIds, int $offset): array
    {
        return $connection->fetchAllAssociative(
            'SELECT bis.*, p.version_id as product_version_id
            FROM custom_entity_diztech_back_in_stock_subscription bis
            INNER JOIN product p ON bis.product_id = p.id
            WHERE bis.subscriber_id IN (?)
            LIMIT ? OFFSET ?',
            [
                $subscriberIds,
                self::FETCH_SIZE,
                $offset,
            ],
            [
                Connection::PARAM_STR_ARRAY,
                \PDO::PARAM_INT,
                \PDO::PARAM_INT,
            ]
        );
    }

    private function prepareSubscriptionBatch(array $subscriptions, array $subscriberMap): array
    {
        $subscriptionBatch = [];
        foreach ($subscriptions as $subscription) {
            if (empty($subscription['product_version_id'])) {
                continue;
            }

            $subscriptionBatch[] = [
                'id' => Uuid::randomBytes(),
                'stock_subscriber_id' => $subscriberMap[$subscription['subscriber_id']],
                'product_id' => $subscription['product_id'],
                'product_version_id' => $subscription['product_version_id'],
                'quantity' => $subscription['quantity'] ?? 1,
                'notified' => $subscription['notified_at'] !== null ? 1 : 0,
                'created_at' => (new \DateTime())->format('Y-m-d H:i:s'),
            ];
        }

        return $subscriptionBatch;
    }

    private function prepareSubscriberData(array $subscribers, array $subscriberSalesChannelMap): array
    {
        $subscriberBatch = [];
        $subscriberMap = [];

        foreach ($subscribers as $subscriber) {
            if (!isset($subscriberSalesChannelMap[$subscriber['id']])) {
                continue;
            }

            $salesChannelData = $subscriberSalesChannelMap[$subscriber['id']];
            $subscriberId = Uuid::randomBytes();
            $subscriberMap[$subscriber['id']] = $subscriberId;
            $languageId = $salesChannelData['language_id'] ? Uuid::fromBytesToHex($salesChannelData['language_id']) : Defaults::LANGUAGE_SYSTEM;

            $subscriberBatch[] = [
                'id' => $subscriberId,
                'email' => $subscriber['endpoint'] ?? $subscriber['email'],
                'customer_id' => $subscriber['customer_id'] ?: null,
                'sales_channel_id' => Uuid::fromHexToBytes($salesChannelData['sales_channel_id']),
                'sales_channel_domain_id' => $salesChannelData['domain_id'],
                'language_id_chain' => json_encode([$languageId]),
                'double_opt_in_accepted' => $subscriber['opted_in'] ? 1 : 0,
                'created_at' => (new \DateTime())->format('Y-m-d H:i:s'),
            ];
        }

        return [$subscriberMap, $subscriberBatch];
    }

    private function migrateSubscribers(Connection $connection, array $subscriberBatch): void
    {
        if ($subscriberBatch === []) {
            return;
        }

        $batches = array_chunk($subscriberBatch, self::BATCH_SIZE);
        foreach ($batches as $batch) {
            $this->batchInsertSubscribers($connection, $batch);
        }
    }

    private function migrateSubscriptions(Connection $connection, array $subscriptionBatch): void
    {
        if ($subscriptionBatch === []) {
            return;
        }

        $batches = array_chunk($subscriptionBatch, self::BATCH_SIZE);
        foreach ($batches as $batch) {
            $this->batchInsertSubscriptions($connection, $batch);
        }
    }

    private function batchInsertSubscribers(Connection $connection, array $subscribers): void
    {
        try {
            $connection->executeStatement(
                'INSERT INTO zeo_stock_subscriber (
                    id,
                    email,
                    customer_id,
                    sales_channel_id,
                    sales_channel_domain_id,
                    language_id_chain,
                    double_opt_in_accepted,
                    created_at
                ) VALUES 
                ' . implode(',', array_fill(0, count($subscribers), '(?, ?, ?, ?, ?, ?, ?, ?)')),
                array_merge(...array_map(static fn($s) => [
                    $s['id'],
                    $s['email'],
                    $s['customer_id'],
                    $s['sales_channel_id'],
                    $s['sales_channel_domain_id'],
                    $s['language_id_chain'],
                    $s['double_opt_in_accepted'],
                    $s['created_at'],
                ], $subscribers)),
            );
        } catch (\Exception $e) {
            echo $e->getMessage();
        }
    }

    private function batchInsertSubscriptions(Connection $connection, array $subscriptions): void
    {
        try {
            $connection->executeStatement(
                'INSERT INTO zeo_stock_subscriber_product (
                    id,
                    stock_subscriber_id,
                    product_id,
                    product_version_id,
                    quantity,
                    notified,
                    created_at
                ) VALUES
                ' . implode(',', array_fill(0, count($subscriptions), '(?, ?, ?, ?, ?, ?, ?)')),
                array_merge(...array_map(static fn($s) => [
                    $s['id'],
                    $s['stock_subscriber_id'],
                    $s['product_id'],
                    $s['product_version_id'],
                    $s['quantity'],
                    $s['notified'],
                    $s['created_at'],
                ], $subscriptions)),
            );
        } catch (\Throwable $e) {
            echo $e->getMessage();
        }
    }

    public function updateDestructive(Connection $connection): void
    {
        // No destructive updates needed
    }
}
