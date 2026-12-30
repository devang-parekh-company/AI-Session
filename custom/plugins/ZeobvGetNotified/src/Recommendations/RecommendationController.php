<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Recommendations;

use Shopware\Core\Framework\Adapter\Translation\AbstractTranslator;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Validation\DataBag\QueryDataBag;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: ['_routeScope' => ['store-api']])]
class RecommendationController extends AbstractController
{
    public const EXTENSION_TEMPLATE = [
        'active' => false,
        'id' => null,
        'requireLicense' => true,
        'category' => null,
        'changelog' => null,
        'description' => null,
        'extensions' => [],
        'iconPath' => 'https://store.shopware.com/media/image/37/86/22/icon5f637343986d1_200x200.png',
        'installed' => false,
        'isCategoryLead' => true,
        'label' => 'Reorder via the administration',
        'language' => null,
        'manufacturer' => 'Zeo',
        'name' => 'ZeobvReorder',
        'position' => 2,
        'region' => null,
        'releaseDate' => null,
        'shortDescription' => 'Reorder via the administration',
        'version' => null,
    ];

    public const CUSTOM_CATEGORIES = [
        'conversion' => [
            'label' => 'Conversion Optimization',
            'name' => 'conversion',
        ],
    ];

    protected AbstractController $decorated;
    protected AbstractTranslator $translator;

    public function __construct(
        AbstractTranslator $translator,
        AbstractController $decorated
    ) {
        $this->translator = $translator;
        $this->decorated = $decorated;
    }

    #[Route(path: '/api/_action/store/recommendation-regions', name: 'api.custom.store.recommendation-regions', methods: ['GET'])]
    public function getRecommendationRegions(Context $context): JsonResponse
    {
        /** @var JsonResponse $response */
        $response = $this->decorated->getRecommendationRegions(...func_get_args());

        if ($response->getContent() === false) {
            return $response;
        }

        $data = json_decode($response->getContent(), true);

        if (! isset($data['items'])) {
            return $response;
        }

        foreach ($data['items'] as &$item) {
            foreach (self::CUSTOM_CATEGORIES as $category) {
                $item['categories'][] = $category;
            }
        }

        return new JsonResponse([
            'items' => $data['items'],
            'total' => count($data['items']),
        ]);
    }

    #[Route(path: '/api/_action/store/recommendations', name: 'api.custom.store.recommendations', methods: ['GET'])]
    public function getRecommendations(Request $request, Context $context): JsonResponse
    {
        $category = $request->query->has('category') ? (string) $request->query->get('category') : null;
        $language = (string) $request->query->get('language', '');

        if (! in_array($category, array_keys(self::CUSTOM_CATEGORIES))) {
            /** @var JsonResponse $response */
            $response = $this->decorated->getRecommendations($request, $context);

            if ($response->getContent() === false) {
                return $response;
            }

            $data = json_decode($response->getContent(), true);

            if (! isset($data['items'])) {
                return $response;
            }
        } else {
            $data = [
                'items' => [],
            ];
        }

        $data['items'] = array_merge($data['items'], $this->getRecommendedPluginsForCategory($category, $language));
        $data['total'] = count($data['items']);

        return new JsonResponse($data);
    }

    #[Route(path: '/api/_action/store/frw/start', name: 'api.custom.store.frw.start', methods: ['POST'])]
    public function frwStart(Context $context): JsonResponse
    {
        return $this->decorated->frwStart($context);
    }

    #[Route(path: '/api/_action/store/language-plugins', name: 'api.custom.store.language-plugins', methods: ['GET'])]
    public function getLanguagePluginList(Context $context): JsonResponse
    {
        return $this->decorated->getLanguagePluginList(...func_get_args());
    }

    #[Route(path: '/api/_action/store/demo-data-plugins', name: 'api.custom.store.demo-data-plugins', methods: ['GET'])]
    public function getDemoDataPluginList(Context $context): JsonResponse
    {
        return $this->decorated->getDemoDataPluginList(...func_get_args());
    }

    #[Route(path: '/api/_action/store/frw/login', name: 'api.custom.store.frw.login', methods: ['POST'])]
    public function frwLogin(RequestDataBag $requestDataBag, Context $context): JsonResponse
    {
        return $this->decorated->frwLogin(...func_get_args());
    }

    #[Route(path: '/api/_action/store/license-domains', name: 'api.custom.store.license-domains', methods: ['GET'])]
    public function getDomainList(Context $context): JsonResponse
    {
        return $this->decorated->getDomainList(...func_get_args());
    }

    #[Route(path: '/api/_action/store/verify-license-domain', name: 'api.custom.store.verify-license-domain', methods: ['POST'])]
    public function verifyDomain(QueryDataBag $params, Context $context): JsonResponse
    {
        return $this->decorated->verifyDomain(...func_get_args());
    }

    #[Route(path: '/api/_action/store/frw/finish', name: 'api.custom.store.frw.finish', methods: ['POST'])]
    public function frwFinish(QueryDataBag $params, Context $context): JsonResponse
    {
        return $this->decorated->frwFinish(...func_get_args());
    }

    private function getRecommendedPluginsForCategory(?string $category, ?string $language): array
    {
        $recommendations = [];

        switch ($category) {
            case 'tools':
                foreach ($this->getTools($language) as $index => $item) {
                    $recommendation = self::EXTENSION_TEMPLATE;
                    $recommendation['position'] = $index;
                    $recommendations[] = array_merge($recommendation, $item);
                }
                break;
            case 'conversion':
                foreach ($this->getConversion($language) as $index => $item) {
                    $recommendation = self::EXTENSION_TEMPLATE;
                    $recommendation['position'] = $index;
                    $recommendations[] = array_merge($recommendation, $item);
                }
                break;
        }

        return $recommendations;
    }

    private function getTools(string $language): array
    {
        return [
            [
                'id' => '12364',
                'name' => 'ZeobvReorder',
                'installed' => class_exists('Zeobv\Reorder\ZeobvReorder'),
                'active' => class_exists('Zeobv\Reorder\ZeobvReorder'),
                'manufacturer' => 'Zeo',
                'requireLicense' => ! class_exists('Zeobv\Reorder\ZeobvReorder'),
                'iconPath' => 'https://sbp-plugin-images.s3.eu-west-1.amazonaws.com/phpN9yXAf',
                'label' => $this->translator->trans('ZeobvReorder.label', [], 'messages', $language),
                'shortDescription' => $this->translator->trans('ZeobvReorder.shortDescription', [], 'messages', $language),
            ],[
                'id' => '13603',
                'name' => 'ZeobvClickToStorefront',
                'installed' => class_exists('Zeobv\ClickToStorefront\ZeobvClickToStorefront'),
                'active' => class_exists('Zeobv\ClickToStorefront\ZeobvClickToStorefront'),
                'manufacturer' => 'Zeo',
                'requireLicense' => ! class_exists('Zeobv\ClickToStorefront\ZeobvClickToStorefront'),
                'iconPath' => 'https://sbp-plugin-images.s3.eu-west-1.amazonaws.com/phpVKxZ4E',
                'label' => $this->translator->trans('ZeobvClickToStorefront.label', [], 'messages', $language),
                'shortDescription' => $this->translator->trans('ZeobvClickToStorefront.shortDescription', [], 'messages', $language),
            ],
        ];
    }

    private function getConversion(string $language): array
    {
        return [
            [
                'id' => '14784',
                'name' => 'ZeobvBestPracticeCheckout',
                'installed' => class_exists('Zeobv\BestPracticeCheckout\ZeobvBestPracticeCheckout'),
                'active' => class_exists('Zeobv\BestPracticeCheckout\ZeobvBestPracticeCheckout'),
                'manufacturer' => 'Zeo',
                'requireLicense' => ! class_exists('Zeobv\BestPracticeCheckout\ZeobvBestPracticeCheckout'),
                'iconPath' => 'https://sbp-plugin-images.s3.eu-west-1.amazonaws.com/phpRpKEiL',
                'label' => $this->translator->trans('ZeobvBestPracticeCheckout.label', [], 'messages', $language),
                'shortDescription' => $this->translator->trans('ZeobvBestPracticeCheckout.shortDescription', [], 'messages', $language),
            ],[
                'id' => '14670',
                'name' => 'ZeobvFacetedNavigation',
                'installed' => class_exists('Zeobv\FacetedNavigation\ZeobvFacetedNavigation'),
                'active' => class_exists('Zeobv\FacetedNavigation\ZeobvFacetedNavigation'),
                'manufacturer' => 'Zeo',
                'requireLicense' => ! class_exists('Zeobv\FacetedNavigation\ZeobvFacetedNavigation'),
                'iconPath' => 'https://sbp-plugin-images.s3.eu-west-1.amazonaws.com/phpBiXKnh',
                'label' => $this->translator->trans('ZeobvFacetedNavigation.label', [], 'messages', $language),
                'shortDescription' => $this->translator->trans('ZeobvFacetedNavigation.shortDescription', [], 'messages', $language),
            ],[
                'id' => '12755',
                'name' => 'ZeobvCartRecovery',
                'installed' => class_exists('Zeobv\CartRecovery\ZeobvCartRecovery'),
                'active' => class_exists('Zeobv\CartRecovery\ZeobvCartRecovery'),
                'manufacturer' => 'Zeo',
                'requireLicense' => ! class_exists('Zeobv\CartRecovery\ZeobvCartRecovery'),
                'iconPath' => 'https://sbp-plugin-images.s3.eu-west-1.amazonaws.com/phpU5jZEo',
                'label' => $this->translator->trans('ZeobvCartRecovery.label', [], 'messages', $language),
                'shortDescription' => $this->translator->trans('ZeobvCartRecovery.shortDescription', [], 'messages', $language),
            ],[
                'id' => '13622',
                'name' => 'ZeobvUnavailableProductRedirects',
                'installed' => class_exists('Zeobv\UnavailableProductRedirects\ZeobvUnavailableProductRedirects'),
                'active' => class_exists('Zeobv\UnavailableProductRedirects\ZeobvUnavailableProductRedirects'),
                'manufacturer' => 'Zeo',
                'requireLicense' => ! class_exists('Zeobv\UnavailableProductRedirects\ZeobvUnavailableProductRedirects'),
                'iconPath' => 'https://sbp-plugin-images.s3.eu-west-1.amazonaws.com/phpS6LRj9',
                'label' => $this->translator->trans('ZeobvUnavailableProductRedirects.label', [], 'messages', $language),
                'shortDescription' => $this->translator->trans('ZeobvUnavailableProductRedirects.shortDescription', [], 'messages', $language),
            ],
        ];
    }
}
