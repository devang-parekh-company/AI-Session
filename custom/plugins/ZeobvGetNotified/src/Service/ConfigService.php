<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Service;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Shopware\Core\System\SystemConfig\SystemConfigService;

class ConfigService
{
    public const BACKORDERS_DENIED_PRESENTATION_ALWAYS = 'do-nothing';
    public const BACKORDERS_DENIED_PRESENTATION_NEVER = 'hide';
    public const BACKORDERS_DENIED_PRESENTATION_EXCLUSIVE = 'exclusive';

    public function __construct(
        private SystemConfigService $configService,
        private Connection $connection
    ) {
    }

    public function getActive(SalesChannelEntity $salesChannel): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.active', $salesChannel->getId());
    }

    public function getDoubleOptInEnabled(SalesChannelEntity $salesChannel): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.doubleOptInEnabled', $salesChannel->getId());
    }

    public function getUseFlowBuilder(?SalesChannelEntity $salesChannel = null): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.useFlowBuilder', $salesChannel ? $salesChannel->getId() : null);
    }

    public function getUseFlowBuilderForDoubleOptIn(?SalesChannelEntity $salesChannel = null): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.useFlowBuilderForDoubleOptIn', $salesChannel ? $salesChannel->getId() : null);
    }

    public function setLastRunTimestamp(?SalesChannelEntity $salesChannel = null, bool $clear = false): void
    {
        $currentTimestamp = date("Y-m-d H:i:s.v");
        $salesChannelId = $salesChannel ? Uuid::fromHexToBytes($salesChannel->getId()) : null;
        $valueArray = ['_value' => $clear ? false : time() * 1000];
        $jsonValue = json_encode($valueArray);
        $id = Uuid::randomBytes();

        $lastRunTimestampId = $this->getConfigId("ZeobvGetNotified.config.lastRunTimestamp", $salesChannel ? $salesChannel->getId() : null);

        if ($lastRunTimestampId) {
            $sql = "UPDATE system_config
            SET configuration_value = :value,
                updated_at = :updatedAt
            WHERE configuration_key = 'ZeobvGetNotified.config.lastRunTimestamp'
              AND id = :id;";

            $stmt = $this->connection->prepare($sql);

            $stmt->execute([
                'id' => Uuid::fromHexToBytes($lastRunTimestampId),
                'value' => $jsonValue,
                'updatedAt' => $currentTimestamp,
            ]);
        } else {
            $sql = "INSERT INTO system_config (id, configuration_key, configuration_value, created_at, sales_channel_id)
            VALUES (:id, 'ZeobvGetNotified.config.lastRunTimestamp', :value, :createdAt, :salesChannelId)";

            // Prepare and execute the statement
            $stmt = $this->connection->prepare($sql);

            $stmt->execute([
                'id' => $id,
                'value' => $jsonValue,
                'createdAt' => $currentTimestamp,
                'salesChannelId' => $salesChannelId,
            ]);
        }
    }

    public function getHideStockSubscriptionFormOnClearanceSale(SalesChannelEntity $salesChannel): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.hideStockSubscriptionFormOnClearanceSale', $salesChannel->getId());
    }

    public function getBackordersDeniedPresentation(SalesChannelEntity $salesChannel): string
    {
        return $this->configService->getString('ZeobvGetNotified.config.backordersDeniedPresentation', $salesChannel->getId());
    }

    public function getReplaceAddToCart(SalesChannelEntity $salesChannel): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.replaceAddToCart', $salesChannel->getId());
    }

    public function getShowNotificationBell(SalesChannelEntity $salesChannel): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.showNotificationBell', $salesChannel->getId());
    }

    public function getHideStockSubscriptionFormOnListingPage(SalesChannelEntity $salesChannel): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.hideStockSubscriptionFormOnListingPage', $salesChannel->getId());
    }

    public function getDisableQuantityField(SalesChannelEntity $salesChannel): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.disableQuantityField', $salesChannel->getId());
    }

    public function getUseAvailableStock(?SalesChannelEntity $salesChannel = null): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.useAvailableStock', $salesChannel ? $salesChannel->getId() : null);
    }

    public function getMinimalStockThreshold(SalesChannelEntity $salesChannel): int
    {
        $minStockThreshold = $this->configService->get('ZeobvGetNotified.config.minimalStockThreshold', $salesChannel->getId());
        return !is_null($minStockThreshold) ? intval($minStockThreshold) : 0;
    }

    public function getAutoRemoveOnNotified(SalesChannelEntity $salesChannel): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.autoRemoveOnNotified', $salesChannel->getId());
    }

    public function getMinimalStockThresholdForNotification(?SalesChannelEntity $salesChannel = null): int
    {
        return $this->configService->getInt('ZeobvGetNotified.config.minimalStockThresholdForNotification', $salesChannel ? $salesChannel->getId() : null);
    }

    public function getNotificationBatchSize(?SalesChannelEntity $salesChannel = null): int
    {
        return $this->configService->getInt('ZeobvGetNotified.config.notificationBatchSize', $salesChannel ? $salesChannel->getId() : null);
    }

    public function getReceiveNotificationEmailOnNewSubscription(string $scId): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.receiveNotificationEmailOnNewSubscription', $scId);
    }

    public function getNotificationEmail(string $scId): string
    {
        return $this->configService->getString('ZeobvGetNotified.config.notificationEmail', $scId);
    }

    public function getHideIfNotLoggedIn(string $scId): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.hideIfNotLoggedIn', $scId);
    }

    public function getCustomerGroupWhitelist(string $scId): array
    {
        $whitelist = $this->configService->get('ZeobvGetNotified.config.customerGroupWhitelist', $scId);

        if (!is_array($whitelist)) {
            return [];
        }

        return $whitelist;
    }

    public function getShowPrivacyStatement(string $scId): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.showPrivacyStatement', $scId);
    }

    public function getShowTitle(string $scId): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.showTitle', $scId);
    }

    private function getConfigId(string $key, ?string $salesChannelId = null): ?string
    {
        // Modify the query to handle null sales channel IDs
        $query = 'SELECT HEX(id) as id FROM system_config WHERE configuration_key = :key';

        // Add conditionally based on salesChannelId
        if ($salesChannelId !== null) {
            $query .= ' AND sales_channel_id = :salesChannelId';
        } else {
            $query .= ' AND sales_channel_id IS NULL';
        }

        // Prepare parameters
        $params = ['key' => $key];
        if ($salesChannelId !== null) {
            $params['salesChannelId'] = Uuid::fromHexToBytes($salesChannelId);
        }

        $ids = $this->connection->fetchAllAssociative($query, $params);

        $id = current(array_column($ids, 'id'));

        if ($id === false) {
            return null;
        }

        return $id;
    }

    public function getRemoveDoubleOptinNotConfirm(SalesChannelEntity $salesChannel): bool
    {
        return $this->configService->getBool('ZeobvGetNotified.config.removeDoubleOptinNotConfirm', $salesChannel->getId());
    }

    public function getRemoveDoubleOptinNotConfirmHours(SalesChannelEntity $salesChannel): int
    {
        $removeDoubleOptinNotConfirmHours = $this->configService->get('ZeobvGetNotified.config.removeDoubleOptinNotConfirmHours', $salesChannel->getId());
        return !is_null($removeDoubleOptinNotConfirmHours) ? intval($removeDoubleOptinNotConfirmHours) : 96;
    }
}
