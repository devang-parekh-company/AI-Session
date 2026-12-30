<?php declare(strict_types=1);

namespace Zeobv\GetNotified\Service;

use Shopware\Core\Content\Mail\Service\AbstractMailService as SwagMailService;
use Shopware\Core\Content\MailTemplate\MailTemplateCollection;
use Shopware\Core\Content\MailTemplate\MailTemplateEntity;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandlerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\SalesChannel\Aggregate\SalesChannelDomain\SalesChannelDomainCollection;
use Shopware\Core\System\SalesChannel\Aggregate\SalesChannelDomain\SalesChannelDomainEntity;
use Shopware\Core\System\SalesChannel\Context\AbstractSalesChannelContextFactory;
use Shopware\Core\System\SalesChannel\Context\SalesChannelContextService;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\Mime\Email;
use Zeobv\GetNotified\Entity\WaitlistSubscriber\WaitlistSubscriberEntity;

final class WaitlistEmailService
{
    /**
     * @param EntityRepository<ProductCollection> $productRepository
     * @param EntityRepository<MailTemplateCollection> $mailTemplateRepository
     * @param EntityRepository<SalesChannelDomainCollection> $salesChannelDomainRepository
     */
    public function __construct(
        private SwagMailService $mailService,
        private EntityRepository $productRepository,
        private EntityRepository $mailTemplateRepository,
        private SeoUrlPlaceholderHandlerInterface $seoUrlPlaceholderHandler,
        private AbstractSalesChannelContextFactory $salesChannelContextFactory,
        private EntityRepository $salesChannelDomainRepository
    ) {
    }

    public function sendWaitlistConfirmation(
        string $email,
        string $productId,
        SalesChannelContext $context
    ): ?Email {
        $product = $this->loadProductWithCover($productId, $context->getContext());
        $mailTemplate = $this->getMailTemplate('get_notified.waitlist_confirmation', $context->getLanguageId(), $context->getContext());
        
        if (!$mailTemplate) {
            return null;
        }

        $mailData = [
            'recipients' => [$email => $email],
            'salesChannelId' => $context->getSalesChannelId(),
            'subject' => $mailTemplate->getSubject(),
            'senderName' => $mailTemplate->getSenderName(),
            'contentPlain' => $mailTemplate->getContentPlain(),
            'contentHtml' => $mailTemplate->getContentHtml(),
            'mediaIds' => [],
        ];

        $templateData = [
            'product' => $product,
            'salesChannel' => $context->getSalesChannel(),
        ];

        return $this->mailService->send($mailData, $context->getContext(), $templateData);
    }

    public function sendLaunchNotification(
        WaitlistSubscriberEntity $waitlistSubscriber,
        Context $context
    ): ?Email {
        $product = $this->loadProductWithCover($waitlistSubscriber->getProductId(), $context);
        $languageId = $waitlistSubscriber->getLanguage() ?? $context->getLanguageId();
        $mailTemplate = $this->getMailTemplate('get_notified.waitlist_notification', $languageId, $context);

        if (!$mailTemplate) {
            return null;
        }

        $this->assignProductUrl($product, $waitlistSubscriber, $context);

        $mailData = [
            'recipients' => [$waitlistSubscriber->getEmail() => $waitlistSubscriber->getEmail()],
            'salesChannelId' => $waitlistSubscriber->getSalesChannelId(),
            'subject' => $mailTemplate->getSubject(),
            'senderName' => $mailTemplate->getSenderName(),
            'contentPlain' => $mailTemplate->getContentPlain(),
            'contentHtml' => $mailTemplate->getContentHtml(),
            'mediaIds' => [],
        ];

        $templateData = [
            'product' => $product,
            'salesChannel' => null,
        ];

        return $this->mailService->send($mailData, $context, $templateData);
    }

    private function loadProductWithCover(string $productId, Context $context): ?ProductEntity
    {
        $product = $this->loadProduct($productId, $context);
        
        if ($this->shouldLoadParentCover($product)) {
            $this->assignParentCover($product, $context);
        }

        return $product;
    }

    private function loadProduct(string $productId, Context $context): ?ProductEntity
    {
        $criteria = new Criteria([$productId]);
        $criteria->addAssociation('cover.media');
        return $this->productRepository->search($criteria, $context)->first();
    }

    private function shouldLoadParentCover(?ProductEntity $product): bool
    {
        return $product && $product->getParentId() && !$product->getCover();
    }

    private function assignParentCover(ProductEntity $product, Context $context): void
    {
        $parentCriteria = new Criteria([$product->getParentId()]);
        $parentCriteria->addAssociation('cover.media');
        /** @var ProductEntity|null $parent */
        $parent = $this->productRepository->search($parentCriteria, $context)->first();
        
        if ($parent && $parent->getCover()) {
            $product->setCover($parent->getCover());
        }
    }

    private function assignProductUrl(?ProductEntity $product, WaitlistSubscriberEntity $waitlistSubscriber, Context $context): void
    {
        if (!$product) {
            return;
        }

        $salesChannelDomain = $this->getSalesChannelDomain($waitlistSubscriber->getSalesChannelId(), $context);
        if (!$salesChannelDomain) {
            return;
        }

        $placeholder = $this->seoUrlPlaceholderHandler->generate('frontend.detail.page', [
            'productId' => $waitlistSubscriber->getProductId(),
        ]);

        $salesChannelId = $waitlistSubscriber->getSalesChannelId();
        if ($salesChannelId) {
            $url = $this->seoUrlPlaceholderHandler->replace(
                $placeholder,
                $salesChannelDomain->getUrl(),
                $this->salesChannelContextFactory->create(
                    '',
                    $salesChannelId,
                    [
                        SalesChannelContextService::LANGUAGE_ID => $salesChannelDomain->getLanguageId(),
                    ]
                )
            );

            $product->assign(['url' => $url]);
        }
    }

    private function getMailTemplate(string $technicalName, string $languageId, Context $context): ?MailTemplateEntity
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('mailTemplateType.technicalName', $technicalName));
        $criteria->addAssociation('mailTemplateType');

        $contextLanguage = $context->assign([
            'languageIdChain' => [$languageId, $context->getLanguageId()],
        ]);

        /** @var MailTemplateEntity|null $mailTemplate */
        $mailTemplate = $this->mailTemplateRepository->search($criteria, $contextLanguage)->first();
       
        if (!$mailTemplate) {
            return null;
        }

        $senderName = $mailTemplate->getTranslation('senderName');
        $subject = $mailTemplate->getTranslation('subject');
        $contentHtml = $mailTemplate->getTranslation('contentHtml');
        $contentPlain = $mailTemplate->getTranslation('contentPlain');

        $mailTemplate->setSenderName(is_string($senderName) ? $senderName : '');
        $mailTemplate->setSubject(is_string($subject) ? $subject : null);
        $mailTemplate->setContentHtml(is_string($contentHtml) ? $contentHtml : null);
        $mailTemplate->setContentPlain(is_string($contentPlain) ? $contentPlain : null);

        return $mailTemplate;
    }

    private function getSalesChannelDomain(?string $salesChannelId, Context $context): ?SalesChannelDomainEntity
    {
        if (!$salesChannelId) {
            return null;
        }

        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('salesChannelId', $salesChannelId));
        $criteria->setLimit(1);

        $result = $this->salesChannelDomainRepository->search($criteria, $context)->first();
        return $result instanceof SalesChannelDomainEntity ? $result : null;
    }
}
