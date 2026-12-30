<?php declare(strict_types=1);

namespace Zeobv\GetNotified\ScheduledTasks\Tasks\WaitlistSubscriber;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;

class LaunchNotificationTask extends ScheduledTask
{
    public static function getTaskName(): string
    {
        return 'zeobv_get_notified.launch_notification_task';
    }

    public static function getDefaultInterval(): int
    {
        return 60;
    }
}
