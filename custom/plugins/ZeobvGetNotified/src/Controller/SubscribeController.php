<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Controller;

use Shopware\Core\System\SalesChannel\Aggregate\SalesChannelDomain\SalesChannelDomainEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Routing\Attribute\Route;
use Zeobv\GetNotified\Service\StockSubscriptionService;

#[Route(defaults: ['_routeScope' => ['storefront']])]
class SubscribeController extends StorefrontController
{
    public function __construct(
        protected StockSubscriptionService $stockSubscriptionService
    ) {
    }

    #[Route(
        path: '/zeobv/get-notified/subscribe',
        name: 'frontend.zeobv.get-notified.subscribe',
        defaults: ['XmlHttpRequest' => true, '_captcha' => true],
        methods: ['POST']
    )]
    public function subscribe(Request $request, SalesChannelContext $salesChannelContext): JsonResponse
    {
        $data = $request->request->all();

        $items = $data['items'] ?? null;
        $email = $data['email'] ?? null;
        /** @var string|null $domainId */
        $domainId = $data['domainId'] ?? null;

        if (!is_array($items)) {
            throw new HttpException(400, 'Items must be an array');
        }

        /** @var string $email */

        return $this->json(
            $this->upsertSubscription(
                $request,
                $items,
                $salesChannelContext,
                $email,
                $domainId
            )
        );
    }

    private function upsertSubscription(Request $request, array $items, SalesChannelContext $salesChannelContext, ?string $email = null, ?string $domainId = null): array
    {
        $customer = $salesChannelContext->getCustomer();
        $email = $email === null && isset($customer) ? $customer->getEmail() : $email;
        if (isset($customer) && $customer->hasExtension('b2bEmployee')) {
            /** @var \Shopware\Commercial\B2B\EmployeeManagement\Entity\Employee\EmployeeEntity $b2bEmployee */
            $b2bEmployee = $customer->getExtension('b2bEmployee');
            if ($b2bEmployee instanceof \Shopware\Commercial\B2B\EmployeeManagement\Entity\Employee\EmployeeEntity) {
                $email = $b2bEmployee->getEmail();
            }
        }

        if (
            empty($items)
            || empty($email)
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            return [
                'success' => false,
                'error' => 'invalidEmailMessage',
                'data' => [],
            ];
        }

        $products = array_map(static function ($item) {
            return [
                'productId' => $item['id'],
                'quantity' => intval($item['quantity']),
            ];
        }, $items);

        try {
            # added fallback if sw-domain-id is not set, first fall back on href default lang domain, else just get the id of first domain
            /** @var string|null $domainId */
            $domainId = $domainId ?? ($salesChannelContext->getSalesChannel()->getHreflangDefaultDomainId() ??
                $salesChannelContext->getSalesChannel()->getDomains()->first()->getId());
            $domainId = strval($domainId);

            $salesChannelDomains = $salesChannelContext->getSalesChannel()->getDomains()->filter(
                static function (SalesChannelDomainEntity $domain) use ($domainId) {
                    return $domain->getId() === $domainId;
                }
            );

            if ($salesChannelDomains->count() < 1) {
                return [
                    'success' => false,
                    'error' => 'salesChannelDomainsExceptionMessage',
                    'data' => [],
                ];
            }

            $actionPerformed = $this->stockSubscriptionService->subscribeToProducts(
                $request,
                $email,
                $products,
                $salesChannelDomains->first(),
                $salesChannelContext,
                $customer
            );
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => [],
            ];
        }

        return [
            'success' => true,
            'action' => $actionPerformed,
            'doubleOptInEnabled' => $this->stockSubscriptionService->doubleOptInEnabled($salesChannelContext->getSalesChannel()),
            'data' => [
                'email' => $email,
                'products' => $products,
            ],
        ];
    }
}
