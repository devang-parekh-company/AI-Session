<?php declare(strict_types=1);

namespace Zeobv\GetNotified\Controller;

use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Zeobv\GetNotified\Entity\WaitlistSubscriber\WaitlistSubscriberCollection;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route(defaults: ['_routeScope' => ['storefront']])]
class WaitlistController extends StorefrontController
{
    /**
     * @param EntityRepository<WaitlistSubscriberCollection> $waitlistRepository
     */
    public function __construct(
        private EntityRepository $waitlistRepository,
        private TranslatorInterface $translator
    ) {
    }

    #[Route(path: '/zeobv/waitlist/subscribe', name: 'zeobv.waitlist.subscribe', defaults: ['XmlHttpRequest' => true], methods: ['POST','GET'])]
    public function subscribe(Request $request, SalesChannelContext $context): JsonResponse
    {
        $productId = $request->request->get('productId');
        $email = $request->request->get('email') ?? $context->getCustomer()?->getEmail();

        if (!$email) {
            return new JsonResponse(['success' => false, 'message' => $this->translator->trans('zeobv.prelaunch.emailRequired')]);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return new JsonResponse(['success' => false, 'message' => $this->translator->trans('zeobv.prelaunch.invalidEmail')]);
        }

        if (!$productId) {
            return new JsonResponse(['success' => false, 'message' => $this->translator->trans('zeobv.prelaunch.productRequired')]);
        }

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('email', $email));
        $criteria->addFilter(new EqualsFilter('productId', $productId));
        $criteria->addFilter(new EqualsFilter('status', 'pending'));
        $existing = $this->waitlistRepository->search($criteria, $context->getContext())->first();
        if ($existing) {
            return new JsonResponse(['success' => false, 'message' => $this->translator->trans('zeobv.prelaunch.alreadySubscribed')]);
        }

        try {
            $this->waitlistRepository->create([
                [
                    'id' => Uuid::randomHex(),
                    'productId' => $productId,
                    'salesChannelId' => $context->getSalesChannelId(),
                    'language' => $context->getLanguageId(),
                    'email' => $email,
                    'status' => 'pending',
                ]
            ], $context->getContext());

            return new JsonResponse(['success' => true]);
        } catch (\Throwable $e) {
            return new JsonResponse(['success' => false, 'message' => $this->translator->trans('zeobv.prelaunch.errorOccurred')]);
        }
    }
}
