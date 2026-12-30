<?php declare(strict_types=1);

namespace Zeobv\GetNotified\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
use Symfony\Component\Finder\Finder;
use Zeobv\GetNotified\ZeobvGetNotified;

class Migration1785157464BackInStockNotificationTranslations extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1785157464;
    }

    public function update(Connection $connection): void
    {
        $templateId = $connection->executeQuery(
            'SELECT LOWER(HEX(mail_template.id)) FROM mail_template
             INNER JOIN mail_template_type ON mail_template.mail_template_type_id = mail_template_type.id
             WHERE mail_template_type.technical_name = :name',
            ['name' => ZeobvGetNotified::BACK_IN_STOCK_MAIL_TEMPLATE_NAME]
        )->fetchOne();

        if (!$templateId) {
            return;
        }

        $translations = [
            'de-DE' => 'Schnell! Das Produkt, {{ product.translated.name }}, das du wolltest, ist wieder auf Lager',
            'nl-NL' => 'Snel! Dat product, {{ product.translated.name }}, dat je wilde is weer terug op voorraad',
        ];

        foreach ($translations as $locale => $subject) {
            $languageId = $this->getLanguageIdByLocale($connection, $locale);

            if (!$languageId) {
                continue;
            }

            $exists = $connection->executeQuery(
                'SELECT 1 FROM mail_template_translation WHERE mail_template_id = UNHEX(:id) AND language_id = UNHEX(:lang)',
                ['id' => $templateId, 'lang' => $languageId]
            )->fetchOne();

            if ($exists) {
                continue;
            }

            $connection->executeStatement(
                'INSERT INTO mail_template_translation (mail_template_id, language_id, subject, sender_name, content_html, content_plain, created_at)
                VALUES (UNHEX(:id), UNHEX(:lang), :subject, :sender, :html, :plain, :createdAt)',
                [
                    'id' => $templateId,
                    'lang' => $languageId,
                    'subject' => $subject,
                    'sender' => '{{ salesChannel.name }}',
                    'html' => $this->getMailTemplate($locale, 'html'),
                    'plain' => $this->getMailTemplate($locale, 'plain'),
                    'createdAt' => date('Y-m-d H:i:s'),
                ]
            );
        }
    }

    public function updateDestructive(Connection $connection): void
    {
    }

    private function getMailTemplate(string $locale, string $type): ?string
    {
        $path = __DIR__ . '/../Resources/views/email/' . $locale . '/' . ZeobvGetNotified::BACK_IN_STOCK_MAIL_TEMPLATE_NAME;

        if (!is_dir($path)) {
            return null;
        }

        $finder = new Finder();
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
