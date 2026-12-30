<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\ScheduledTasks\Tasks\RemoveDoubleOptinNotConfim;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;

class RemoveDoubleOptinNotConfimTask extends ScheduledTask
{
    public static function getTaskName(): string
    {
        return 'zeo_get_notified.remove_double_optin_not_confim_task';
    }

    public static function getDefaultInterval(): int
    {
        return 60; # 1 minute
    }
}
