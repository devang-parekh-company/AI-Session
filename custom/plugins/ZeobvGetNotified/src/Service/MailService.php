<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Service;

use Shopware\Core\Content\Mail\Service\AbstractMailService as SwagMailService;
use Shopware\Core\Content\MailTemplate\MailTemplateEntity;
use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandlerInterface;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Api\Context\SystemSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\SalesChannel\Context\AbstractSalesChannelContextFactory;
use Shopware\Core\System\SalesChannel\Context\SalesChannelContextService;
use Symfony\Component\Mime\Email;
use Zeobv\GetNotified\Entity\StockSubscriber\Aggregate\StockSubscriberProduct;
use Zeobv\GetNotified\Entity\StockSubscriber\StockSubscriber;
use Zeobv\GetNotified\ZeobvGetNotified;

class MailService
{
    public function __construct(
        private SeoUrlPlaceholderHandlerInterface $seoUrlPlaceholderHandler,
        private AbstractSalesChannelContextFactory $salesChannelContextFactory,
        private EntityRepository $mailTemplateRepository,
        private EntityRepository $stockSubscriberRepository,
        private SwagMailService $swMailService
    ) {
    }

    public function sendBackInStockNotification(StockSubscriberProduct $stockSubscriberProduct, Context $context, ?string $mailTemplateId = null): ?Email
    {
        $stockSubscriber = $stockSubscriberProduct->getStockSubscriber();

        $context = $this->getLanguageContext($context, $stockSubscriber->getLanguageIdChain());

        if ($mailTemplateId === null) {
            $mailTemplateEntity = $this->getMailTemplate(
                ZeobvGetNotified::BACK_IN_STOCK_MAIL_TEMPLATE_NAME,
                $context
            );
        } else {
            $mailTemplateEntity = $this->getMailTemplate(
                $mailTemplateId,
                $context,
                false
            );
        }

        if (is_null($mailTemplateEntity)) {
            return null;
        }

        $mailData = $this->getBackInStockNotificationMailData($stockSubscriberProduct->getStockSubscriber(), $mailTemplateEntity);
        $templateData = $this->getBackInStockNotificationMailTemplateData($stockSubscriberProduct, $mailTemplateEntity);

        return $this->swMailService->send(
            $mailData,
            $context,
            $templateData
        );
    }

    public function sendNewSubscriptionMail(string $email, array $payload, Context $context): ?Email
    {
        if (!key_exists('stockSubscriberId', $payload) || !key_exists('productId', $payload)) {
            return null;
        }

        $criteria = new Criteria([$payload['stockSubscriberId']]);
        $criteria->addAssociations(['products.product', 'salesChannel', 'salesChannelDomain']);

        /** @var StockSubscriber|null $stockSubscriber */
        $stockSubscriber = $this->stockSubscriberRepository->search($criteria, $context)->first();

        if (!$stockSubscriber instanceof StockSubscriber) {
            return null;
        }

        $context = $this->getLanguageContext($context, $stockSubscriber->getLanguageIdChain());

        /** @var MailTemplateEntity|null $mailTemplateEntity */
        $mailTemplateEntity = $this->getMailTemplate(
            ZeobvGetNotified::NEW_SUBSCRIBER_MAIL_TEMPLATE_NAME,
            $context
        );

        if ($mailTemplateEntity === null) {
            return null;
        }

        $mailData = $this->getNewSubscriberNotificationMailData($stockSubscriber, $mailTemplateEntity, $email);
        $templateData = $this->getNewSubscriberNotificationMailTemplateData($stockSubscriber, $mailTemplateEntity, $payload['productId']);

        if ($mailData === null || $templateData === null) {
            return null;
        }

        return $this->swMailService->send(
            $mailData,
            $context,
            $templateData
        );
    }

    public function sendDoubleOptIn(string $stockSubscriberId, ?string $mailTemplateId = null): Email|string|array|null
    {
        $context = Context::createDefaultContext();
        $criteria = new Criteria([$stockSubscriberId]);
        $criteria->addAssociations(['products.product', 'products.product.cover', 'salesChannel', 'salesChannelDomain', 'products.product.options', 'products.product.options.group', 'products.product.variation','products.product.price']);
        $context->setConsiderInheritance(true);
        /** @var StockSubscriber|null $stockSubscriber */
        $stockSubscriber = $this->stockSubscriberRepository->search($criteria, $context)->first();

        if (
            !$stockSubscriber instanceof StockSubscriber
            || $stockSubscriber->getDoubleOptInAccepted()
        ) {
            return 'skip';
        }

        $context = $this->getLanguageContext($context, $stockSubscriber->getLanguageIdChain());

        /** @var MailTemplateEntity|null $mailTemplateEntity */
        $mailTemplateEntity = $this->getMailTemplate(
            $mailTemplateId ?: ZeobvGetNotified::DOUBLE_OPT_IN_MAIL_TEMPLATE_NAME,
            $context,
            $mailTemplateId !== null ? false : true
        );

        if ($mailTemplateEntity === null) {
            return 'missing_template';
        }

        $mailData = $this->getDoubleOptInMailData($stockSubscriber, $mailTemplateEntity);
        $templateData = $this->getDoubleOptInMailTemplateData($stockSubscriber, $mailTemplateEntity);

        $result = $this->swMailService->send(
            $mailData,
            $context,
            $templateData
        );

        if ($result === null) {
            return [
                'mailData' => $mailData,
                'templateData' => $templateData,
            ];
        }

        return $result;
    }

    protected function getBackInStockNotificationMailData(StockSubscriber $stockSubscriber, MailTemplateEntity $mailTemplate): array
    {
        $customer = $stockSubscriber->getCustomer();

        return [
            'recipients' => [
                $stockSubscriber->getEmail() => $customer ? $customer->getFirstName() : '',
            ],
            'salesChannelId' => $stockSubscriber->getSalesChannelId(),
            'subject' => $mailTemplate->getSubject(),
            'senderName' => $mailTemplate->getSenderName(),
            'contentPlain' => $mailTemplate->getContentPlain(),
            'contentHtml' => $mailTemplate->getContentHtml(),
            'mediaIds' => [],
        ];
    }

    protected function getBackInStockNotificationMailTemplateData(StockSubscriberProduct $stockSubscriberProduct, MailTemplateEntity $mailTemplate): array
    {
        $stockSubscriber = $stockSubscriberProduct->getStockSubscriber();
        $templateData = $mailTemplate->jsonSerialize();
        $templateData['zeoStockSubscriber'] = $stockSubscriber;
        $templateData['customer'] = $stockSubscriber->getCustomer();
        $templateData['product'] = $stockSubscriberProduct->getProduct();

        $placeholder = $this->seoUrlPlaceholderHandler->generate('frontend.detail.page', [
            'productId' => $stockSubscriberProduct->getProductId(),
        ]);

        $url = $this->seoUrlPlaceholderHandler->replace(
            $placeholder,
            $stockSubscriber->getSalesChannelDomain()->getUrl(),
            $this->salesChannelContextFactory->create(
                $stockSubscriber->getSalesChannelId(),
                $stockSubscriber->getSalesChannelDomain()->getSalesChannelId(),
                [
                    SalesChannelContextService::CUSTOMER_ID => $stockSubscriber->getCustomerId(),
                    SalesChannelContextService::DOMAIN_ID => $stockSubscriber->getSalesChannelDomainId(),
                    SalesChannelContextService::LANGUAGE_ID => $stockSubscriber->getSalesChannelDomain()->getLanguageId(),
                ]
            )
        );

        $templateData['product']->assign(['url' => $url]);

        return $templateData;
    }

    protected function getNewSubscriberNotificationMailData(StockSubscriber $stockSubscriber, MailTemplateEntity $mailTemplate, string $email): ?array
    {
        // Explode the string using both commas and semicolons as separators
        $emailsSplit = preg_split('/[,;]+/', $email);
        // Trim whitespace from each email address
        /** @var array $emailsSplit */
        $emails = array_map('trim', $emailsSplit);
        $recipientEmails = [];
        foreach ($emails as $mail) {
            $recipientEmails[$mail] = 'Admin';
        }

        return [
            'recipients' => $recipientEmails,
            'salesChannelId' => $stockSubscriber->getSalesChannelId(),
            'subject' => $mailTemplate->getSubject(),
            'senderName' => $mailTemplate->getSenderName(),
            'contentPlain' => $mailTemplate->getContentPlain(),
            'contentHtml' => $mailTemplate->getContentHtml(),
            'mediaIds' => [],
        ];
    }

    protected function getNewSubscriberNotificationMailTemplateData(StockSubscriber $stockSubscriber, MailTemplateEntity $mailTemplate, string $productId): ?array
    {
        /** @var StockSubscriberProduct|null $subscriptionProduct */
        $subscriptionProduct = $stockSubscriber->getProducts()->filterByProperty('productId', $productId)->first();

        if (is_null($subscriptionProduct)) {
            return null;
        }

        $templateData = $mailTemplate->jsonSerialize();
        $templateData['stockSubscriber'] = $stockSubscriber;
        $templateData['subscriptionProduct'] = $subscriptionProduct;
        $templateData['product'] = $subscriptionProduct->getProduct();
        $templateData['customer'] = $stockSubscriber->getCustomer();

        return $templateData;
    }

    protected function getDoubleOptInMailData(StockSubscriber $stockSubscriber, MailTemplateEntity $mailTemplate): array
    {
        $customer = $stockSubscriber->getCustomer();

        return [
            'recipients' => [
                $stockSubscriber->getEmail() => $customer ? $customer->getFirstName() : '',
            ],
            'salesChannelId' => $stockSubscriber->getSalesChannelId(),
            'subject' => $mailTemplate->getSubject(),
            'senderName' => $mailTemplate->getSenderName(),
            'contentPlain' => $mailTemplate->getContentPlain(),
            'contentHtml' => $mailTemplate->getContentHtml(),
            'mediaIds' => [],
        ];
    }

    protected function getDoubleOptInMailTemplateData(StockSubscriber $stockSubscriber, MailTemplateEntity $mailTemplate): array
    {
        $templateData = $mailTemplate->jsonSerialize();
        $templateData['zeoStockSubscriber'] = $stockSubscriber;
        $templateData['customer'] = $stockSubscriber->getCustomer();
        $templateData['products'] = $stockSubscriber->getProducts();

        $placeholder = $this->seoUrlPlaceholderHandler->generate('zeobv.get_notified.double-opt-in.confirm', [
            'id' => $stockSubscriber->getId(),
        ]);

        $url = $this->seoUrlPlaceholderHandler->replace(
            $placeholder,
            $stockSubscriber->getSalesChannelDomain()->getUrl(),
            $this->salesChannelContextFactory->create(
                $stockSubscriber->getSalesChannelId(),
                $stockSubscriber->getSalesChannelDomain()->getSalesChannelId(),
                [
                    SalesChannelContextService::CUSTOMER_ID => $stockSubscriber->getCustomerId(),
                    SalesChannelContextService::DOMAIN_ID => $stockSubscriber->getSalesChannelDomainId(),
                    SalesChannelContextService::LANGUAGE_ID => $stockSubscriber->getSalesChannelDomain()->getLanguageId(),
                ]
            )
        );

        $templateData['confirmUrl'] = $url;

        return $templateData;
    }

    private function getMailTemplate(string $templateId, Context $context, bool $useNameAsId = true): ?MailTemplateEntity
    {
        if ($useNameAsId) {
            $criteria = new Criteria();
            $criteria->addFilter(
                new EqualsFilter('mailTemplateType.technicalName', $templateId)
            );
        } else {
            $criteria = new Criteria([$templateId]);
        }

        $criteria->addAssociation('mailTemplateType');

        /** @var MailTemplateEntity|null $mailTemplateEntity */
        $mailTemplateEntity = $this->mailTemplateRepository->search($criteria, $context)->first();

        if ($mailTemplateEntity === null) {
            return null;
        }

        $mailTemplateEntity->setSenderName($mailTemplateEntity->getTranslation('senderName'));
        $mailTemplateEntity->setDescription($mailTemplateEntity->getTranslation('description'));
        $mailTemplateEntity->setSubject($mailTemplateEntity->getTranslation('subject'));
        $mailTemplateEntity->setContentHtml($mailTemplateEntity->getTranslation('contentHtml'));
        $mailTemplateEntity->setContentPlain($mailTemplateEntity->getTranslation('contentPlain'));

        return $mailTemplateEntity;
    }

    private function getLanguageContext(Context $context, array $languageIdChain): Context
    {
        if (empty($languageIdChain)) {
            $languageIdChain[] = Defaults::LANGUAGE_SYSTEM;
        }
        if (!in_array(Defaults::LANGUAGE_SYSTEM, $languageIdChain)) {
            $languageIdChain[] = Defaults::LANGUAGE_SYSTEM;
        }

        return new Context(
            new SystemSource(),
            [],
            Defaults::CURRENCY,
            $languageIdChain,
            $context->getVersionId(),
            $context->getCurrencyFactor(),
            true
        );
    }
}
