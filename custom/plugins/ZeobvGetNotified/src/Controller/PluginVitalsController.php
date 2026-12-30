<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;
use Zeobv\GetNotified\Service\PluginVitalsService;

#[Route(defaults: ['_routeScope' => ['api']])]
class PluginVitalsController extends AbstractController
{
    public function __construct(
        protected PluginVitalsService $vitalsService
    )
    {
    }

    #[Route(path: '/api/_action/zeobv-get-notified/plugin-vitals/check', name: 'api.action.zeobv-get-notified.plugin-vitals.check', methods: ['POST'])]
    public function checkVitals(): JsonResponse
    {
        try {
            $this->vitalsService->checkVitals();

            return $this->json([
                'valid' => true,
                'message' => 'zeobv-get-notified.vitalsCheck.ok',
            ]);
        } catch (Throwable $e) {
            return $this->json([
                'valid' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
