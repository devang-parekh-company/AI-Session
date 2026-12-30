<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Data;

class CustomField
{
    public const PRODUCT_SUBSCRIBER_COUNT = 'zeobvGetNotifiedStockSubscriberCount';
    public const PRODUCT_NEVER_NOTIFY = 'zeobvGetNotifiedNeverNotify';
    public const PRODUCT_MIN_STOCK_TO_NOTIFY = 'zeobvGetNotifiedMinStockToNotify';

    public static function all(): array
    {
        return [
            self::PRODUCT_SUBSCRIBER_COUNT,
            self::PRODUCT_NEVER_NOTIFY,
            self::PRODUCT_MIN_STOCK_TO_NOTIFY,
        ];
    }

    public static function type(string $name): string
    {
        return match ($name) {
            self::PRODUCT_SUBSCRIBER_COUNT => 'int',
            self::PRODUCT_NEVER_NOTIFY => 'bool',
            self::PRODUCT_MIN_STOCK_TO_NOTIFY => 'int',
            default => 'string',
        };
    }
}
