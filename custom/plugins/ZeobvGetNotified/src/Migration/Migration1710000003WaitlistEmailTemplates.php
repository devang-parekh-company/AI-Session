<?php declare(strict_types=1);

namespace Zeobv\GetNotified\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Migration\MigrationStep;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\Finder\Finder;

class Migration1710000003WaitlistEmailTemplates extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1710000003;
    }

    public function update(Connection $connection): void
    {
        $this->createNotificationTemplate($connection);
        $this->createConfirmationTemplate($connection);
    }

    public function updateDestructive(Connection $connection): void
    {
    }

    private function createNotificationTemplate(Connection $connection): void
    {
        $data = $connection->executeQuery(
            'SELECT id FROM mail_template_type WHERE technical_name = :name',
            ['name' => 'get_notified.waitlist_notification']
        )->fetchOne();

        if ($data) {
            return;
        }

        $typeId = Uuid::randomHex();
        $templateId = Uuid::randomHex();

        $connection->executeStatement(
            'INSERT INTO mail_template_type (id, technical_name, available_entities, created_at)
            VALUES (UNHEX(:id), :name, :entities, :createdAt)',
            [
                'id' => $typeId,
                'name' => 'get_notified.waitlist_notification',
                'entities' => json_encode(['product' => 'product', 'salesChannel' => 'sales_channel']),
                'createdAt' => date('Y-m-d H:i:s'),
            ]
        );

        $connection->executeStatement(
            'INSERT INTO mail_template_type_translation (mail_template_type_id, language_id, name, created_at)
            VALUES (UNHEX(:typeId), UNHEX(:langId), :name, :createdAt)',
            [
                'typeId' => $typeId,
                'langId' => Defaults::LANGUAGE_SYSTEM,
                'name' => 'Pre-Launch Waitlist Notification',
                'createdAt' => date('Y-m-d H:i:s'),
            ]
        );

        $connection->executeStatement(
            'INSERT INTO mail_template (id, mail_template_type_id, system_default, created_at)
            VALUES (UNHEX(:id), UNHEX(:typeId), :systemDefault, :createdAt)',
            [
                'id' => $templateId,
                'typeId' => $typeId,
                'systemDefault' => 0,
                'createdAt' => date('Y-m-d H:i:s'),
            ]
        );

        $enLanguageId = $this->getLanguageIdByLocale($connection, 'en-GB');
        $deLanguageId = $this->getLanguageIdByLocale($connection, 'de-DE');
        $nlLanguageId = $this->getLanguageIdByLocale($connection, 'nl-NL');

        if ($enLanguageId) {
            $connection->executeStatement(
                'INSERT INTO mail_template_translation (mail_template_id, language_id, subject, sender_name, content_html, content_plain, created_at)
                VALUES (UNHEX(:templateId), UNHEX(:langId), :subject, :senderName, :html, :plain, :createdAt)',
                [
                    'templateId' => $templateId,
                    'langId' => $enLanguageId,
                    'subject' => 'Product now available: {{ product.translated.name }}',
                    'senderName' => '{{ salesChannel.name }}',
                    'html' => $this->getMailTemplate('en-GB', 'html'),
                    'plain' => $this->getMailTemplate('en-GB', 'plain'),
                    'createdAt' => date('Y-m-d H:i:s'),
                ]
            );
        }

        if ($deLanguageId) {
            $connection->executeStatement(
                'INSERT INTO mail_template_translation (mail_template_id, language_id, subject, sender_name, content_html, content_plain, created_at)
                VALUES (UNHEX(:templateId), UNHEX(:langId), :subject, :senderName, :html, :plain, :createdAt)',
                [
                    'templateId' => $templateId,
                    'langId' => $deLanguageId,
                    'subject' => 'Produkt jetzt verfügbar: {{ product.translated.name }}',
                    'senderName' => '{{ salesChannel.name }}',
                    'html' => $this->getMailTemplate('de-DE', 'html'),
                    'plain' => $this->getMailTemplate('de-DE', 'plain'),
                    'createdAt' => date('Y-m-d H:i:s'),
                ]
            );
        }

        if ($nlLanguageId) {
            $connection->executeStatement(
                'INSERT INTO mail_template_translation (mail_template_id, language_id, subject, sender_name, content_html, content_plain, created_at)
                VALUES (UNHEX(:templateId), UNHEX(:langId), :subject, :senderName, :html, :plain, :createdAt)',
                [
                    'templateId' => $templateId,
                    'langId' => $nlLanguageId,
                    'subject' => 'Product nu beschikbaar: {{ product.translated.name }}',
                    'senderName' => '{{ salesChannel.name }}',
                    'html' => $this->getMailTemplate('nl-NL', 'html'),
                    'plain' => $this->getMailTemplate('nl-NL', 'plain'),
                    'createdAt' => date('Y-m-d H:i:s'),
                ]
            );
        }
    }

    private function createConfirmationTemplate(Connection $connection): void
    {
        $data = $connection->executeQuery(
            'SELECT id FROM mail_template_type WHERE technical_name = :name',
            ['name' => 'get_notified.waitlist_confirmation']
        )->fetchOne();

        if ($data) {
            return;
        }

        $typeId = Uuid::randomHex();
        $templateId = Uuid::randomHex();

        $connection->executeStatement(
            'INSERT INTO mail_template_type (id, technical_name, available_entities, created_at)
            VALUES (UNHEX(:id), :name, :entities, :createdAt)',
            [
                'id' => $typeId,
                'name' => 'get_notified.waitlist_confirmation',
                'entities' => json_encode(['product' => 'product', 'salesChannel' => 'sales_channel']),
                'createdAt' => date('Y-m-d H:i:s'),
            ]
        );

        $connection->executeStatement(
            'INSERT INTO mail_template_type_translation (mail_template_type_id, language_id, name, created_at)
            VALUES (UNHEX(:typeId), UNHEX(:langId), :name, :createdAt)',
            [
                'typeId' => $typeId,
                'langId' => Defaults::LANGUAGE_SYSTEM,
                'name' => 'Pre-Launch Waitlist Confirmation',
                'createdAt' => date('Y-m-d H:i:s'),
            ]
        );

        $connection->executeStatement(
            'INSERT INTO mail_template (id, mail_template_type_id, system_default, created_at)
            VALUES (UNHEX(:id), UNHEX(:typeId), :systemDefault, :createdAt)',
            [
                'id' => $templateId,
                'typeId' => $typeId,
                'systemDefault' => 0,
                'createdAt' => date('Y-m-d H:i:s'),
            ]
        );

        $enLanguageId = $this->getLanguageIdByLocale($connection, 'en-GB');
        $deLanguageId = $this->getLanguageIdByLocale($connection, 'de-DE');
        $nlLanguageId = $this->getLanguageIdByLocale($connection, 'nl-NL');

        if ($enLanguageId) {
            $connection->executeStatement(
                'INSERT INTO mail_template_translation (mail_template_id, language_id, subject, sender_name, content_html, content_plain, created_at)
                VALUES (UNHEX(:templateId), UNHEX(:langId), :subject, :senderName, :html, :plain, :createdAt)',
                [
                    'templateId' => $templateId,
                    'langId' => $enLanguageId,
                    'subject' => "You're on the waitlist for {{ product.translated.name }}",
                    'senderName' => '{{ salesChannel.name }}',
                    'html' => $this->getMailTemplate('en-GB', 'html', 'confirmation'),
                    'plain' => $this->getMailTemplate('en-GB', 'plain', 'confirmation'),
                    'createdAt' => date('Y-m-d H:i:s'),
                ]
            );
        }

        if ($deLanguageId) {
            $connection->executeStatement(
                'INSERT INTO mail_template_translation (mail_template_id, language_id, subject, sender_name, content_html, content_plain, created_at)
                VALUES (UNHEX(:templateId), UNHEX(:langId), :subject, :senderName, :html, :plain, :createdAt)',
                [
                    'templateId' => $templateId,
                    'langId' => $deLanguageId,
                    'subject' => 'Sie stehen auf der Warteliste für {{ product.translated.name }}',
                    'senderName' => '{{ salesChannel.name }}',
                    'html' => $this->getMailTemplate('de-DE', 'html', 'confirmation'),
                    'plain' => $this->getMailTemplate('de-DE', 'plain', 'confirmation'),
                    'createdAt' => date('Y-m-d H:i:s'),
                ]
            );
        }

        if ($nlLanguageId) {
            $connection->executeStatement(
                'INSERT INTO mail_template_translation (mail_template_id, language_id, subject, sender_name, content_html, content_plain, created_at)
                VALUES (UNHEX(:templateId), UNHEX(:langId), :subject, :senderName, :html, :plain, :createdAt)',
                [
                    'templateId' => $templateId,
                    'langId' => $nlLanguageId,
                    'subject' => 'U staat op de wachtlijst voor {{ product.translated.name }}',
                    'senderName' => '{{ salesChannel.name }}',
                    'html' => $this->getMailTemplate('nl-NL', 'html', 'confirmation'),
                    'plain' => $this->getMailTemplate('nl-NL', 'plain', 'confirmation'),
                    'createdAt' => date('Y-m-d H:i:s'),
                ]
            );
        }
    }

    private function getMailTemplate(string $locale, string $type, string $template = 'notification'): ?string
    {
        $finder = new Finder();
        $path = __DIR__ . '/../Resources/views/email/' . $locale . '/prelaunch.waitlist_' . $template;

        if (!is_dir($path)) {
            return null;
        }

        $finder->files()->in($path);

        foreach ($finder as $file) {
            if ($type === $file->getFilenameWithoutExtension()) {
                return $file->getContents();
            }
        }

        return null;
    }

    private function getLanguageIdByLocale(Connection $connection, string $locale): ?string
    {
        $result = $connection->executeQuery(
            'SELECT LOWER(HEX(language.id)) as id FROM language 
            INNER JOIN locale ON language.locale_id = locale.id 
            WHERE locale.code = :code',
            ['code' => $locale]
        )->fetchOne();

        return is_string($result) ? $result : null;
    }
}
