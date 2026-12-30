<?php declare(strict_types=1);

namespace Zeobv\GetNotified\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
use Symfony\Component\Finder\Finder;
use Zeobv\GetNotified\ZeobvGetNotified;

/**
 * Migration1785157464BackInStockNotificationTranslations inserts de-DE/nl-NL
 * translations keyed by their actual language id. On shops whose *system*
 * default language is itself German or Dutch, the original (buggy)
 * Migration1631705520BackInStockNotification already occupies that exact
 * language id with English content inserted under Defaults::LANGUAGE_SYSTEM -
 * so the per-language exists-check in the other migration correctly, but
 * wrongly, treats it as "already translated" and skips it.
 *
 * This migration detects that specific leftover-English-in-the-system-slot
 * case (matched by exact subject text, so a merchant's own edits are never
 * touched) and corrects it in place, then makes sure every locale the plugin
 * ships (en-GB/de-DE/nl-NL) has its own row if the shop has that language.
 */
class Migration1785208286BackInStockNotificationSystemLanguageFix extends MigrationStep
{
    private const ORIGINAL_EN_SUBJECT = 'Quick! That product, {{ product.translated.name }}, you wanted is back in stock!';

    private const LOCALE_SUBJECTS = [
        'en-GB' => self::ORIGINAL_EN_SUBJECT,
        'de-DE' => 'Schnell! Das Produkt, {{ product.translated.name }}, das du wolltest, ist wieder auf Lager',
        'nl-NL' => 'Snel! Dat product, {{ product.translated.name }}, dat je wilde is weer terug op voorraad',
    ];

    public function getCreationTimestamp(): int
    {
        return 1785208286;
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

        foreach (self::LOCALE_SUBJECTS as $locale => $subject) {
            $languageId = $this->getLanguageIdByLocale($connection, $locale);

            if (!$languageId) {
                continue;
            }

            $existingSubject = $connection->executeQuery(
                'SELECT subject FROM mail_template_translation WHERE mail_template_id = UNHEX(:id) AND language_id = UNHEX(:lang)',
                ['id' => $templateId, 'lang' => $languageId]
            )->fetchOne();

            if ($existingSubject === false) {
                // No row at all for this locale yet - insert fresh.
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
                continue;
            }

            // A row already exists for this locale. Only touch it if it's
            // still the untouched English placeholder from the original bug
            // (i.e. this locale's language id is where LANGUAGE_SYSTEM
            // happened to point, and the shop's default language isn't
            // English) - never overwrite a merchant's own edits.
            if ($locale !== 'en-GB' && $existingSubject === self::ORIGINAL_EN_SUBJECT) {
                $connection->executeStatement(
                    'UPDATE mail_template_translation SET subject = :subject, content_html = :html, content_plain = :plain
                     WHERE mail_template_id = UNHEX(:id) AND language_id = UNHEX(:lang)',
                    [
                        'id' => $templateId,
                        'lang' => $languageId,
                        'subject' => $subject,
                        'html' => $this->getMailTemplate($locale, 'html'),
                        'plain' => $this->getMailTemplate($locale, 'plain'),
                    ]
                );
            }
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
