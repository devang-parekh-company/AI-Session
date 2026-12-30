<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Controller;

use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route(defaults: ['_routeScope' => ['storefront']])]
class CheckProductSubscribeController extends StorefrontController
{
    public function __construct(
        protected EntityRepository $stockSubscriberRepository
    )
    {
    }

    #[Route(path: '/zeobv/get-notified/checkProductSubscribedStatus', name: 'frontend.zeobv.get-notified.check.product.subscribed.status', defaults: ['XmlHttpRequest' => true], methods: ['POST'])]
    public function checkProductSubscribedStatus(Request $request, SalesChannelContext $salesChannelContext): JsonResponse
    {

        $content = json_decode($request->getContent(), true);

        if (!$salesChannelContext->getCustomer()) {
            return new JsonResponse([
                'success' => false,
                'error' => 'customerNotLogin',
                'data' => [],
            ]);
        }

        if (empty($content) || !isset($content[0]['productId'])) {
            return new JsonResponse([
                'success' => false,
                'error' => 'invalidRequest',
                'data' => [],
            ]);
        }

        $productId = $content[0]['productId'];
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('customerId', $salesChannelContext->getCustomer()->getId()));
        $criteria->addFilter(new EqualsFilter('products.productId', $productId));
        $criteria->addAssociation('products.product');

        $stockSubscriberProducts = $this->stockSubscriberRepository->search($criteria, $salesChannelContext->getContext());

        if ($stockSubscriberProducts->getTotal() > 0) {
            return new JsonResponse([
                'success' => true,
                'action' => '',
                'data' => [],
            ]);
        }

        return new JsonResponse([
            'success' => false,
            'error' => 'notStockSubscriberProducts',
            'data' => [],
        ]);
    }

}
