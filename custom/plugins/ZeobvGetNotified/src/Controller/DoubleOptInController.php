<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Controller;

use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

#[Route(defaults: ['_routeScope' => ['storefront']])]
class DoubleOptInController extends StorefrontController
{
    public function __construct(
        protected EntityRepository $stockSubscriberRepository
    ) {
    }

    #[Route(path: '/zeobv/get-notified/double-opt-in/{id}', name: 'zeobv.get_notified.double-opt-in.confirm', methods: ['GET'])]
    public function subscribe(Request $request, SalesChannelContext $salesChannelContext): RedirectResponse
    {

        $subscriberId = $request->attributes->get('id');

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('id', $subscriberId));
        $subscriberData = $this->stockSubscriberRepository->search($criteria, $salesChannelContext->getContext());
        if($subscriberData->getTotal() === 0){
            $this->addFlash(self::DANGER, $this->trans('zeo-get-notified.doubleOptIn.subscriberNotFound'));
            return $this->redirectToRoute('frontend.account.login.page');
        }
        try {
            $result = $this->stockSubscriberRepository->update([
                [
                    'id' => $subscriberId,
                    'doubleOptInAccepted' => true,
                ],
            ], $salesChannelContext->getContext());
        } catch (Throwable $e) {
            $this->addFlash(self::DANGER, $this->trans('zeo-get-notified.doubleOptIn.error'));
        }

        if (isset($result)) {
            $this->addFlash(self::SUCCESS, $this->trans('zeo-get-notified.doubleOptIn.success'));
        }

        return $this->redirectToRoute('frontend.account.login.page');
    }
}
