<?php declare(strict_types=1);

namespace Zeobv\GetNotified\ScheduledTasks\Handlers\WaitlistSubscriber;

use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Zeobv\GetNotified\ScheduledTasks\Tasks\WaitlistSubscriber\LaunchNotificationTask;
use Zeobv\GetNotified\Service\WaitlistEmailService;
use Symfony\Component\Console\Output\OutputInterface;

#[AsMessageHandler(handles: LaunchNotificationTask::class)]
class LaunchNotificationTaskHandler extends ScheduledTaskHandler
{
    public function __construct(
        EntityRepository $scheduledTaskRepository,
        LoggerInterface $logger,
        private EntityRepository $waitlistSubscriberRepository,
        private EntityRepository $productRepository,
        private WaitlistEmailService $emailService
    ) { 
        parent::__construct($scheduledTaskRepository, $logger);
    }

    public static function getHandledMessages(): iterable
    {
        return [LaunchNotificationTask::class];
    }

    public function run(?OutputInterface $output = null, int $verbosity = OutputInterface::VERBOSITY_QUIET): void
    {
        $this->processNotifications(Context::createCLIContext());
    }

    private function processNotifications(Context $context): void
    {
        $batchSize = 10;

        $subscriberCriteria = new Criteria();
        $subscriberCriteria->addFilter(new EqualsFilter('status', 'pending'));
        $subscriberCriteria->addAssociation('product');
        $subscriberCriteria->setLimit($batchSize);
        $subscribers = $this->waitlistSubscriberRepository->search($subscriberCriteria, $context);
       
        $updateIds = [];
        $notifiedProductIds = [];

        foreach ($subscribers as $subscriber) {
            /** @var \Zeobv\GetNotified\Entity\WaitlistSubscriber\WaitlistSubscriberEntity $subscriber */
            $product = $subscriber->getProduct();

            if (!$product) {
                continue;
            }

            $customFields = $product->getCustomFields() ?? [];
            $isPreLaunch = $customFields['zeobvPreLaunchEnabled'] ?? false;

            if (!$isPreLaunch) {
                $this->emailService->sendLaunchNotification($subscriber, $context);
                $updateIds[] = ['id' => $subscriber->getId(), 'status' => 'notified'];
                $notifiedProductIds[$product->getId()] = $product->getId();
            }
        }

        if (!empty($updateIds)) {
            $this->waitlistSubscriberRepository->update($updateIds, $context);
        }

        $this->disablePreLaunchForCompletedProducts($notifiedProductIds, $context);
    }

    private function disablePreLaunchForCompletedProducts(array $productIds, Context $context): void
    {
        foreach ($productIds as $productId) {
            $pendingCriteria = new Criteria();
            $pendingCriteria->addFilter(new EqualsFilter('productId', $productId));
            $pendingCriteria->addFilter(new EqualsFilter('status', 'pending'));
            $pendingCriteria->setLimit(1);

            $pendingCount = $this->waitlistSubscriberRepository->search($pendingCriteria, $context)->getTotal();

            if ($pendingCount === 0) {
                $this->productRepository->update([[
                    'id' => $productId,
                    'customFields' => [
                        'zeobvPreLaunchEnabled' => false,
                        'zeobvPreLaunchExpectedDate' => null
                    ]
                ]], $context);
            }
        }
    }
}
