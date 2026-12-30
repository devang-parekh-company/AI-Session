<?php

declare(strict_types=1);

namespace Zeobv\GetNotified\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Migration\MigrationStep;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\Finder\Finder;
use Zeobv\GetNotified\ZeobvGetNotified;

class Migration1631705520BackInStockNotification extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1631705520;
    }

    public function update(Connection $connection): void
    {
        try {
            $connection->executeQuery(
                'SELECT `id`, `template_data` FROM `mail_template_type` LIMIT 1'
            )->fetchAllAssociative();
            $includeTemplateData = true;
        } catch (\Throwable $e) {
            $includeTemplateData = false;
        }

        if ($includeTemplateData) {
            $data = $connection->executeQuery('SELECT `id`, `template_data` FROM `mail_template_type` where `technical_name` = :name', [
                'name' => ZeobvGetNotified::BACK_IN_STOCK_MAIL_TEMPLATE_NAME,
            ])->fetchAllAssociative();
        }

        if (! empty($data)) {
            if ($data[0]['template_data'] === null) {
                $connection->executeStatement('UPDATE `mail_template_type` SET `template_data` = :data WHERE `id` = :id', [
                    'id' => $data[0]['id'],
                    'data' => json_encode($this->getTemplateTypeTemplateData()),
                ]);
            }
            return;
        }

        $mailTemplateTypeId = Uuid::randomHex();
        $mailTemplateId = Uuid::randomHex();
        $mailTemplateTypeData = $this->getMailTemplateTypeData($mailTemplateTypeId, $includeTemplateData);
        $mailTemplateTypeTranslationData = $this->getMailTemplateTypeTranslationData($mailTemplateTypeId);
        $mailTemplateData = $this->getMailTemplateData($mailTemplateId, $mailTemplateTypeId);
        $mailTemplateTranslationsData = $this->getMailTemplateTranslationsData($mailTemplateId);

        try {
            $connection->beginTransaction();

            if ($includeTemplateData) {
                $connection->executeStatement(
                    'INSERT INTO `mail_template_type` (id, technical_name, available_entities, template_data, created_at)
                    VALUES (UNHEX(:id),:technicalName,:availableEntities,:templateData, :createdAt)',
                    $mailTemplateTypeData
                );
            } else {
                $connection->executeStatement(
                    'INSERT INTO `mail_template_type` (id, technical_name, available_entities, created_at)
                    VALUES (UNHEX(:id),:technicalName,:availableEntities, :createdAt)',
                    $mailTemplateTypeData
                );
            }

            $connection->executeStatement(
                'INSERT INTO `mail_template_type_translation` (mail_template_type_id, language_id, name, created_at)
                VALUES (UNHEX(:mailTemplateTypeId),UNHEX(:languageId),:name,:createdAt)',
                $mailTemplateTypeTranslationData
            );

            $connection->executeStatement(
                'INSERT INTO `mail_template` (id, mail_template_type_id, system_default, created_at)
                VALUES (UNHEX(:id), UNHEX(:mailTemplateTypeId), :systemDefault, :createdAt)',
                $mailTemplateData
            );

            $connection->executeStatement(
                'INSERT INTO `mail_template_translation` (mail_template_id, language_id, subject, description, sender_name, content_plain, content_html, created_at)
                VALUES (UNHEX(:mailTemplateId),UNHEX(:languageId),:subject,:description,:senderName,:contentPlain,:contentHtml,:createdAt)',
                $mailTemplateTranslationsData
            );

            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }
    }

    public function updateDestructive(Connection $connection): void
    {
        // implement update destructive
    }

    protected function getMailTemplateData(string $id, string $mailTemplateTypeId): array
    {
        return [
            'id' => $id,
            'mailTemplateTypeId' => $mailTemplateTypeId,
            'systemDefault' => 0,
            'createdAt' => date('Y-m-d H:i:s'),
        ];
    }

    protected function getMailTemplateTranslationsData(string $mailTemplateId): array
    {
        return [
            'mailTemplateId' => $mailTemplateId,
            'languageId' => Defaults::LANGUAGE_SYSTEM,
            'subject' => 'Quick! That product, {{ product.translated.name }}, you wanted is back in stock!',
            'description' => 'Mail template send to customer who subscribed to notified when a product comes back in stock.',
            'senderName' => '{{ salesChannel.name }}',
            'contentPlain' => $this->getMailTemplate('plain'),
            'contentHtml' => $this->getMailTemplate('html'),
            'createdAt' => date('Y-m-d H:i:s'),
        ];
    }

    protected function getMailTemplateTypeData(string $id, bool $includeTemplateDataField = false): array
    {
        $mailTemplateTypeData = [
            'id' => $id,
            'technicalName' => ZeobvGetNotified::BACK_IN_STOCK_MAIL_TEMPLATE_NAME,
            'availableEntities' => json_encode([
                'zeoStockSubscriber' => 'zeo_stock_subscriber',
                'salesChannel' => 'sales_channel',
                'product' => 'product',
                'customer' => 'customer',
            ]),
            'createdAt' => date('Y-m-d H:i:s'),
        ];

        if ($includeTemplateDataField) {
            $mailTemplateTypeData['templateData'] = json_encode($this->getTemplateTypeTemplateData());
        }

        return $mailTemplateTypeData;
    }

    protected function getMailTemplateTypeTranslationData(string $mailTemplateTypeId): array
    {
        return [
            'mailTemplateTypeId' => $mailTemplateTypeId,
            'languageId' => Defaults::LANGUAGE_SYSTEM,
            'name' => 'Enter stock subscriber state: Notified',
            'createdAt' => date('Y-m-d H:i:s'),
        ];
    }

    private function getMailTemplate(string $filename): ?string
    {
        $finder = new Finder();

        // find all files in the current directory
        $finder->files()->in(__DIR__ . '/../Resources/views/email/en-GB/get_notified.stock_notification');

        foreach ($finder as $file) {
            if ($filename === $file->getFilenameWithoutExtension()) {
                return $file->getContents();
            }
        }

        return null;
    }

    private function getTemplateTypeTemplateData(): array
    {
        $id = Uuid::randomHex();
        return [
            'zeoStockSubscriber' => [
                'id' => $id,
                'email' => 'example@gmail.com',
                'customerId' => '580c15d36d6e4b959b5a5ce9074dae08',
                'salesChannelId' => '6d5b12a8049e411cb463296092b0e887',
                'salesChannelDomainId' => '11491d8f829143c9a1f15c9c55e3df0c',
                'createdAt' => '2021-04-08T07:30:38.224+00:00',
                'updatedAt' => '2021-04-08T07:30:38.224+00:00',
                'products' => [
                    [
                        'id' => Uuid::randomHex(),
                        'stockSubscriberId' => $id,
                        'productId' => Uuid::randomHex(),
                        'quantity' => 2,
                        'notified' => 0,
                        'createdAt' => '2021-04-08T07:30:38.224+00:00',
                        'updatedAt' => '2021-04-08T07:30:38.224+00:00',
                        'product' => [
                            'id' => Uuid::randomHex(),
                            'stock' => 2,
                            'available_stock' => 1,
                            'cover' => [
                                'media' => [
                                    'url' => 'https://media.istockphoto.com/id/1249496770/photo/running-shoes.jpg?s=612x612&w=0&k=20&c=b4MahNlk4LH6H1ksJApfnlQ5ZPM3KGhI5i_yqhGD9c4=',
                                ],
                            ],
                            'translated' => [
                                'name' => 'Example product 1',
                            ],
                        ],
                    ],
                    [
                        'id' => Uuid::randomHex(),
                        'stockSubscriberId' => $id,
                        'productId' => Uuid::randomHex(),
                        'quantity' => 1,
                        'notified' => 0,
                        'createdAt' => '2021-04-08T07:30:38.224+00:00',
                        'updatedAt' => '2021-04-08T07:30:38.224+00:00',
                        'product' => [
                            'id' => Uuid::randomHex(),
                            'stock' => 4,
                            'available_stock' => 2,
                            'cover' => [
                                'media' => [
                                    'url' => 'https://media.istockphoto.com/id/1249496770/photo/running-shoes.jpg?s=612x612&w=0&k=20&c=b4MahNlk4LH6H1ksJApfnlQ5ZPM3KGhI5i_yqhGD9c4=',
                                ],
                            ],
                            'translated' => [
                                'name' => 'Example product 2',
                            ],
                        ],
                    ],
                ],
                'salesChannelDomain' => [
                    'id' => '',
                    'salesChannelId' => '6d5b12a8049e411cb463296092b0e887',
                    'language_id' => Defaults::LANGUAGE_SYSTEM,
                    'url' => 'http://localhost',
                    'currencyId' => 'b7d2554b0ce847cd82f3ac9bd1c0dfca',
                    'snippetSetId' => '765a7f1059ee4f75a4592194291d1e1e',
                    'hreflangUseOnlyLocale' => 0,
                    'customFields' => [],
                    'createdAt' => '2021-04-08T07:30:38.224+00:00',
                    'updatedAt' => '2021-04-08T07:30:38.224+00:00',
                ],
            ],
            'subscriptionProduct' => [
                'id' => Uuid::randomHex(),
                'stockSubscriberId' => $id,
                'productId' => Uuid::randomHex(),
                'quantity' => 2,
                'notified' => 0,
                'createdAt' => '2021-04-08T07:30:38.224+00:00',
                'updatedAt' => '2021-04-08T07:30:38.224+00:00',
                'product' => [
                    'id' => Uuid::randomHex(),
                    'stock' => 2,
                    'available_stock' => 1,
                    'cover' => [
                        'media' => [
                            'url' => 'https://media.istockphoto.com/id/1249496770/photo/running-shoes.jpg?s=612x612&w=0&k=20&c=b4MahNlk4LH6H1ksJApfnlQ5ZPM3KGhI5i_yqhGD9c4=',
                        ],
                    ],
                    'translated' => [
                        'name' => 'Example product 1',
                    ],
                ],
            ],
            'product' => [
                'id' => Uuid::randomHex(),
                'stock' => 2,
                'url' => 'http://localhost/Main-product/SWDEMO10001',
                'available_stock' => 1,
                'cover' => [
                    'media' => [
                        'url' => 'https://media.istockphoto.com/id/1249496770/photo/running-shoes.jpg?s=612x612&w=0&k=20&c=b4MahNlk4LH6H1ksJApfnlQ5ZPM3KGhI5i_yqhGD9c4=',
                    ],
                ],
                'translated' => [
                    'name' => 'Example product 1',
                ],
            ],
            'customer' => [
                'groupId' => 'cfbd5018d38d41d8adca10d94fc8bdd6',
                'defaultPaymentMethodId' => 'cf7892d60b794b65b7badae58462715b',
                'salesChannelId' => 'e87ba37297a94629abc2be5ea1d0a1e0',
                'languageId' => '2fbb5fe2e29a4d70aa5854ce7ce3e20b',
                'lastPaymentMethodId' => null,
                'defaultBillingAddressId' => 'a97c45ffcb3246b18a57dff85ebf440e',
                'defaultShippingAddressId' => 'a97c45ffcb3246b18a57dff85ebf440e',
                'customerNumber' => '10061',
                'salutationId' => 'bd3fd9c43c754e02a11d92b7f7cedc4f',
                'firstName' => 'Max',
                'lastName' => 'Mustermann',
                'company' => null,
                'email' => 'testing@example.com',
                'title' => null,
                'vatIds' => null,
                'affiliateCode' => null,
                'campaignCode' => null,
                'active' => false,
                'doubleOptInRegistration' => true,
                'doubleOptInEmailSentDate' => '2021-03-29T14:55:28.861+00:00',
                'doubleOptInConfirmDate' => null,
                'hash' => '6cf0a92813a6465ca445a1039b04fcae',
                'guest' => true,
                'firstLogin' => '2021-03-29T14:55:28.858+00:00',
                'lastLogin' => null,
                'newsletter' => false,
                'birthday' => null,
                'lastOrderDate' => null,
                'orderCount' => 0,
                'createdAt' => '2021-03-29T14:55:28.885+00:00',
                'updatedAt' => null,
                'legacyEncoder' => null,
                'legacyPassword' => null,
                'group' => null,
                'defaultPaymentMethod' => null,
                'salesChannel' => null,
                'language' => null,
                'lastPaymentMethod' => null,
                'salutation' => [
                    'salutationKey' => 'mr',
                    'displayName' => 'Mr.',
                    'letterName' => 'Dear Mr.',
                    'translations' => null,
                    'customers' => null,
                    'customerAddresses' => null,
                    'orderCustomers' => null,
                    'orderAddresses' => null,
                    'newsletterRecipients' => null,
                    '_uniqueIdentifier' => 'bd3fd9c43c754e02a11d92b7f7cedc4f',
                    'versionId' => null,
                    'translated' => [
                        'displayName' => 'Mr.',
                        'letterName' => 'Dear Mr.',
                    ],
                    'createdAt' => '2021-03-09T09:43:59.659+00:00',
                    'updatedAt' => null,
                    'extensions' => [
                        'internal_mapping_storage' => [
                            'apiAlias' => null,
                            'extensions' => [],
                        ],
                        'foreignKeys' => [
                            'apiAlias' => null,
                            'extensions' => [],
                        ],
                    ],
                    'id' => 'bd3fd9c43c754e02a11d92b7f7cedc4f',
                ],
                'defaultBillingAddress' => null,
                'defaultShippingAddress' => null,
                'activeBillingAddress' => null,
                'activeShippingAddress' => null,
                'addresses' => [
                    [
                        'customerId' => '580c15d36d6e4b959b5a5ce9074dae08',
                        'countryId' => 'c0da63f63ceb4d8ebaa5874dbe48f5dc',
                        'countryStateId' => '4629fdb36d08457fadb88272fd3c7d2b',
                        'salutationId' => 'bd3fd9c43c754e02a11d92b7f7cedc4f',
                        'firstName' => 'Max',
                        'lastName' => 'Mustermann',
                        'zipcode' => '12345',
                        'city' => 'Musterstadt',
                        'company' => null,
                        'department' => null,
                        'title' => null,
                        'street' => 'Musterstr. 2',
                        'phoneNumber' => null,
                        'additionalAddressLine1' => null,
                        'additionalAddressLine2' => null,
                        'country' => null,
                        'countryState' => null,
                        'salutation' => null,
                        'customer' => null,
                        'customFields' => null,
                        '_uniqueIdentifier' => 'a97c45ffcb3246b18a57dff85ebf440e',
                        'versionId' => null,
                        'translated' => [],
                        'createdAt' => '2021-03-29T14:55:28.884+00:00',
                        'updatedAt' => null,
                        'extensions' => [
                            'foreignKeys' => [
                                'apiAlias' => null,
                                'extensions' => [],
                            ],
                        ],
                        'id' => 'a97c45ffcb3246b18a57dff85ebf440e',
                    ],
                ],
                'orderCustomers' => null,
                'autoIncrement' => 63,
                'tags' => null,
                'tagIds' => null,
                'promotions' => null,
                'recoveryCustomer' => null,
                'customFields' => null,
                'productReviews' => null,
                'remoteAddress' => null,
                'requestedGroupId' => null,
                'requestedGroup' => null,
                'boundSalesChannelId' => null,
                'boundSalesChannel' => null,
                'wishlists' => null,
                '_uniqueIdentifier' => '580c15d36d6e4b959b5a5ce9074dae08',
                'versionId' => null,
                'translated' => [],
                'extensions' => [
                    'foreignKeys' => [
                        'apiAlias' => null,
                        'extensions' => [],
                    ],
                ],
                'id' => '580c15d36d6e4b959b5a5ce9074dae08',
            ],
            'salesChannel' => [
                'typeId' => '8a243080f92e4c719546314b577cf82b',
                'languageId' => '2fbb5fe2e29a4d70aa5854ce7ce3e20b',
                'currencyId' => 'b7d2554b0ce847cd82f3ac9bd1c0dfca',
                'paymentMethodId' => '11491d8f829143c9a1f15c9c55e3df0c',
                'shippingMethodId' => '03168af91f804087b7bc24eea072c2d6',
                'countryId' => '36159d966ed844e6add50a0a370c99b2',
                'navigationCategoryId' => 'aee8846cc9214295bd832fc436ff0891',
                'navigationCategoryDepth' => 2,
                'homeSlotConfig' => null,
                'homeCmsPageId' => null,
                'homeCmsPage' => null,
                'homeEnabled' => null,
                'homeName' => null,
                'homeMetaTitle' => null,
                'homeMetaDescription' => null,
                'homeKeywords' => null,
                'footerCategoryId' => null,
                'serviceCategoryId' => null,
                'name' => 'Storefront',
                'shortName' => null,
                'accessKey' => 'SWSCATLQZHBWBVZ1SGHNQNBLAQ',
                'currencies' => null,
                'languages' => null,
                'configuration' => null,
                'active' => true,
                'maintenance' => false,
                'maintenanceIpWhitelist' => null,
                'taxCalculationType' => 'horizontal',
                'type' => null,
                'currency' => null,
                'language' => null,
                'paymentMethod' => null,
                'shippingMethod' => null,
                'country' => null,
                'orders' => null,
                'customers' => null,
                'countries' => null,
                'paymentMethods' => null,
                'shippingMethods' => null,
                'translations' => null,
                'domains' => [
                    [
                        'url' => "http => \/\/localhost\/development\/public",
                        'currencyId' => 'b7d2554b0ce847cd82f3ac9bd1c0dfca',
                        'currency' => null,
                        'snippetSetId' => '765a7f1059ee4f75a4592194291d1e1e',
                        'snippetSet' => null,
                        'salesChannelId' => '6d5b12a8049e411cb463296092b0e887',
                        'salesChannel' => null,
                        'languageId' => '2fbb5fe2e29a4d70aa5854ce7ce3e20b',
                        'language' => null,
                        'customFields' => null,
                        'productExports' => null,
                        'salesChannelDefaultHreflang' => null,
                        'hreflangUseOnlyLocale' => false,
                        '_uniqueIdentifier' => '7ed2b68f70284aea83d1c2747b622848',
                        'versionId' => null,
                        'translated' => [],
                        'createdAt' => '2021-04-08T07:30:38.224+00:00',
                        'updatedAt' => null,
                        'extensions' => [
                            'foreignKeys' => [
                                'apiAlias' => null,
                                'extensions' => [],
                            ],
                        ],
                        'id' => '7ed2b68f70284aea83d1c2747b622848',
                    ],
                ],
                'systemConfigs' => null,
                'customFields' => null,
                'navigationCategory' => null,
                'footerCategory' => null,
                'serviceCategory' => null,
                'productVisibilities' => null,
                'mailHeaderFooterId' => null,
                'numberRangeSalesChannels' => null,
                'mailHeaderFooter' => null,
                'customerGroupId' => 'cfbd5018d38d41d8adca10d94fc8bdd6',
                'customerGroup' => null,
                'newsletterRecipients' => null,
                'promotionSalesChannels' => null,
                'documentBaseConfigSalesChannels' => null,
                'productReviews' => null,
                'seoUrls' => null,
                'seoUrlTemplates' => null,
                'mainCategories' => null,
                'paymentMethodIds' => [
                    '02f698f2ca24408bbbd40370ac95275d',
                    '11491d8f829143c9a1f15c9c55e3df0c',
                    '68cd624bbe2946f4afbdc1ae2f389e0e',
                    'e226a70069af441f965e79459acccb41',
                ],
                'productExports' => null,
                'hreflangActive' => false,
                'hreflangDefaultDomainId' => null,
                'hreflangDefaultDomain' => null,
                'analyticsId' => null,
                'analytics' => null,
                'customerGroupsRegistrations' => null,
                'eventActions' => null,
                'boundCustomers' => null,
                'wishlists' => null,
                'landingPages' => null,
                '_uniqueIdentifier' => '6d5b12a8049e411cb463296092b0e887',
                'versionId' => null,
                'translated' => [
                    'name' => 'Storefront',
                    'customFields' => [],
                ],
                'createdAt' => '2021-04-08T07:30:38.224+00:00',
                'updatedAt' => null,
                'extensions' => [
                    'foreignKeys' => [
                        'apiAlias' => null,
                        'extensions' => [],
                    ],
                ],
                'id' => '6d5b12a8049e411cb463296092b0e887',
                'navigationCategoryVersionId' => '0fa91ce3e96a4bc2be4bd9ce752c3425',
                'footerCategoryVersionId' => null,
                'serviceCategoryVersionId' => null,
            ],
        ];
    }
}
