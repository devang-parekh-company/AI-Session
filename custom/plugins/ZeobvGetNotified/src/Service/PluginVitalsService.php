<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Service;

use Doctrine\DBAL\Connection;
use Zeobv\GetNotified\ScheduledTasks\Tasks\StockSubscriber\NotificationTask;

class PluginVitalsService
{
    public function __construct(
        private Connection $connection,
        private StockSubscriptionService $stockSubscriptionService
    ) {
    }

    public function checkVitals(): void
    {
        if ($this->stockSubscriptionService->useFlowBuilder()) {
            return;
        }

        $taskName = NotificationTask::getTaskName();
        $query = 'SELECT * FROM `scheduled_task` WHERE `name` = :taskName';
        $result = $this->connection->executeQuery($query, [
            'taskName' => $taskName,
        ])->fetchAssociative();

        if (! $result) {
            throw new \Exception('zeobv-get-notified.vitalsCheck.taskNotFound');
        }

        if ($result['status'] === 'failed') {
            throw new \Exception('zeobv-get-notified.vitalsCheck.taskFailed');
        }

        if ($result['next_execution_time'] === null) {
            throw new \Exception('zeobv-get-notified.vitalsCheck.taskNotScheduled');
        }

        $date = new \DateTime($result['next_execution_time']);
        $timeDiff = $date->getTimestamp() - (new \DateTime())->getTimestamp();
        $timeDiffPlusValue = (new \DateTime())->getTimestamp() - $date->getTimestamp();

        # check has never been executed before and the next execution time is in the past
        if ($result['last_execution_time'] === null && $timeDiff < 0) {
            if ($result['status'] === 'running' || $result['status'] === 'queued') {
                $this->repairVitals();
                return;
            }
            throw new \Exception('zeobv-get-notified.vitalsCheck.schedulerNotWorking');
        }

        # check has been executed before, but the next execution time is in the past
        if ($result['last_execution_time'] !== null && $timeDiffPlusValue > 500) {
            if ($result['status'] === 'running' || $result['status'] === 'queued') {
                $this->repairVitals();
                return;
            }
            throw new \Exception('zeobv-get-notified.vitalsCheck.schedulerNotWorking');
        }
    }

    public function repairVitals(): void
    {
        $this->resetTaskStatus();
    }

    private function resetTaskStatus(): void
    {
        $taskName = NotificationTask::getTaskName();

        $query = "UPDATE `scheduled_task` SET `status` = 'scheduled' WHERE `name` = :taskName";

        $this->connection->executeStatement($query, [
            'taskName' => $taskName,
        ]);

        $query = 'SELECT * FROM `scheduled_task` WHERE `name` = :taskName';
        $result = $this->connection->executeQuery($query, [
            'taskName' => $taskName,
        ])->fetchAssociative();

        if (! $result) {
            throw new \Exception('zeobv-get-notified.vitalsCheck.taskNotFound');
        }

        if ($result['status'] !== 'scheduled') {
            throw new \Exception('zeobv-get-notified.vitalsCheck.repairFailed');
        }
    }
}
