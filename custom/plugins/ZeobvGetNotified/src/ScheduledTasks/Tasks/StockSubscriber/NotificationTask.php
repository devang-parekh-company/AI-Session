<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\ScheduledTasks\Tasks\StockSubscriber;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;

class NotificationTask extends ScheduledTask
{
    public static function getTaskName(): string
    {
        return 'zeo_get_notified.stock_subscriber_notification_task';
    }

    public static function getDefaultInterval(): int
    {
        return 60; # 1 minute
    }
}
