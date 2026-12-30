<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\MessageBus\Handler;

use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Zeobv\GetNotified\MessageBus\Message\DoubleOptInMessage;
use Zeobv\GetNotified\Service\MailService;

#[AsMessageHandler(handles: DoubleOptInMessage::class)]
class DoubleOptInHandler
{
    public function __construct(
        private MailService $mailService,
        private LoggerInterface $logger
    ) {
    }

    public function __invoke(DoubleOptInMessage $message): void
    {
        try {
            $result = $this->mailService->sendDoubleOptIn(
                $message->getStockSubscriberId(),
                $message->getConfig()['mailTemplateId'] ?? null,
            );

            if ($result === null) {
                $this->logger->error('Failed to handle DoubleOptInMessage, Failed sending mail, see logs for further details.');
                return;
            }

            if ($result === 'skip') {
                $this->logger->error('Skipped sending mail for DoubleOptInMessage.');
                return;
            }

            if (is_array($result)) {
                $data = json_encode($result);
                $this->logger->error($data ? 'Failed handling DoubleOptInMessage:' . $data : 'Failed handling DoubleOptInMessage, no data provided for template.');
                return;
            }

            if ($result === 'missing_template') {
                $this->logger->error('Could not find template for DoubleOptInMessage.');
                return;
            }
        } catch (\Throwable $e) {
            $this->logger->error('Failed to handle DoubleOptInMessage, encountered error: ' . $e->getMessage());
            return;
        }
    }
}
