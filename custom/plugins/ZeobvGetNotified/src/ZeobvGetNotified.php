<?php

declare(strict_types=1);

namespace Zeobv\GetNotified;

use Shopware\Core\Content\MailTemplate\MailTemplateEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Zeobv\GetNotified\Data\CustomField;
use Zeobv\GetNotified\Entity\StockSubscriber\Aggregate\StockSubscriberProductDefinition;
use Zeobv\GetNotified\Entity\StockSubscriber\StockSubscriberDefinition;
use Zeobv\GetNotified\Entity\WaitlistSubscriber\WaitlistSubscriberDefinition;

class ZeobvGetNotified extends Plugin
{
    public const BACK_IN_STOCK_MAIL_TEMPLATE_NAME = 'get_notified.stock_notification';
    public const NEW_SUBSCRIBER_MAIL_TEMPLATE_NAME = 'get_notified.new_subscriber_notification';
    public const DOUBLE_OPT_IN_MAIL_TEMPLATE_NAME = 'get_notified.double_opt_in_notification';
    public const WAITLIST_NOTIFICATION_MAIL_TEMPLATE_NAME = 'get_notified.waitlist_notification';
    public const WAITLIST_CONFIRMATION_MAIL_TEMPLATE_NAME = 'get_notified.waitlist_confirmation';

    public function uninstall(UninstallContext $uninstallContext): void
    {
        if ($uninstallContext->keepUserData()) {
            return;
        }

        $connection = $this->container->get('Doctrine\DBAL\Connection');
        $stockSubscriberProductsTable = StockSubscriberProductDefinition::ENTITY_NAME;
        $stockSubscriberTable = StockSubscriberDefinition::ENTITY_NAME;
        $waitlistSubscriberTable = WaitlistSubscriberDefinition::ENTITY_NAME;
        $connection->executeStatement("DROP TABLE IF EXISTS $stockSubscriberProductsTable");
        $connection->executeStatement("DROP TABLE IF EXISTS $stockSubscriberTable");
        $connection->executeStatement("DROP TABLE IF EXISTS $waitlistSubscriberTable");

        $mailTemplateRepository = $this->container->get('mail_template.repository');
        $mailTemplateTypeRepository = $this->container->get('mail_template_type.repository');

        $criteria = new Criteria();
        $criteria->addAssociation('mailTemplateType');
        $criteria->addFilter(
            new EqualsAnyFilter(
                'mailTemplateType.technicalName',
                [
                    self::BACK_IN_STOCK_MAIL_TEMPLATE_NAME,
                    self::NEW_SUBSCRIBER_MAIL_TEMPLATE_NAME,
                    self::DOUBLE_OPT_IN_MAIL_TEMPLATE_NAME,
                    self::WAITLIST_NOTIFICATION_MAIL_TEMPLATE_NAME,
                    self::WAITLIST_CONFIRMATION_MAIL_TEMPLATE_NAME,
                ]
            )
        );

        $templates = $mailTemplateRepository->search($criteria, $uninstallContext->getContext());

        if ($templates->count() <= 0) {
            return;
        }

        $mailTemplateIds = [];
        $mailTemplateTypeIds = [];

        /** @var MailTemplateEntity $mailTemplate */
        foreach ($templates->getElements() as $mailTemplate) {
            $mailTemplateIds[] = ['id' => $mailTemplate->getId()];

            if (!in_array($mailTemplate->getMailTemplateTypeId(), $mailTemplateTypeIds)) {
                $mailTemplateTypeIds[] = ['id' => $mailTemplate->getMailTemplateTypeId()];
            }
        }

        if (!empty($mailTemplateIds)) {
            $mailTemplateRepository->delete($mailTemplateIds, $uninstallContext->getContext());
        }

        if (!empty($mailTemplateTypeIds)) {
            $mailTemplateTypeRepository->delete($mailTemplateTypeIds, $uninstallContext->getContext());
        }

        $this->removeCustomFields();

        $conn = $this->container->get('Doctrine\DBAL\Connection');

        $customFields = CustomField::all();

        $query = '';
        foreach ($customFields as $customField) {
            $query .= "UPDATE `product_translation` SET `custom_fields` = JSON_REMOVE(`product_translation`.`custom_fields`,'$.$customField');";
        }

        $conn->executeStatement($query);
    }

    private function removeCustomFields(): void
    {
        $connection = $this->container->get('Doctrine\DBAL\Connection');
        
        $connection->executeStatement(
            'UPDATE `product_translation` SET `custom_fields` = JSON_REMOVE(`custom_fields`, "$.zeobvPreLaunchEnabled", "$.zeobvPreLaunchExpectedDate") WHERE JSON_EXTRACT(`custom_fields`, "$.zeobvPreLaunchEnabled") IS NOT NULL OR JSON_EXTRACT(`custom_fields`, "$.zeobvPreLaunchExpectedDate") IS NOT NULL'
        );
    }
}
