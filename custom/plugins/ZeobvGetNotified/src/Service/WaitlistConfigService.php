<?php declare(strict_types=1);

namespace Zeobv\GetNotified\Service;

use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Contracts\Translation\TranslatorInterface;

final class WaitlistConfigService
{
    public function __construct(
        private SystemConfigService $systemConfigService,
        private TranslatorInterface $translator
    ) {
    }

    public function isEnabled(?string $salesChannelId = null): bool
    {
        return (bool) $this->systemConfigService->get('ZeobvGetNotified.config.waitlistEnabled', $salesChannelId);
    }

    public function getButtonLabel(): string
    {
        return $this->translator->trans('zeobv.prelaunch.buttonLabel');
    }

    public function getConfirmationMessage(): string
    {
        return $this->translator->trans('zeobv.prelaunch.confirmationMessage');
    }

    public function getComingSoonLabel(): string
    {
        return $this->translator->trans('zeobv.prelaunch.comingSoonLabel');
    }
}
