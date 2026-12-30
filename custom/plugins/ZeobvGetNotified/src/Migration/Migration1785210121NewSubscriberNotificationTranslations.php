<?php declare(strict_types=1);

namespace Zeobv\GetNotified\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
use Symfony\Component\Finder\Finder;
use Zeobv\GetNotified\ZeobvGetNotified;

/**
 * Migration1631713292NewSubscriberNotification only ever inserts one
 * en-GB/Defaults::LANGUAGE_SYSTEM translation for this mail template, even
 * though German and Dutch content already ships in the plugin's own
 * Resources/views/email folder. This backfills the missing translations for
 * shops with an English system language, and - since the system language can
 * itself be German/Dutch on some shops, in which case the original English
 * content already occupies that exact language id - corrects that leftover
 * English content in place instead of skipping it as "already translated".
 * A merchant's own edits are never touched: only rows whose subject still
 * matches the original hardcoded English string verbatim are replaced.
 */
class Migration1785210121NewSubscriberNotificationTranslations extends MigrationStep
{
    private const ORIGINAL_EN_SUBJECT = '{{ stockSubscriber.email }} subscribed to a product.';

    private const LOCALE_SUBJECTS = [
        'en-GB' => self::ORIGINAL_EN_SUBJECT,
        'de-DE' => '{{ stockSubscriber.email }} hat ein Produkt abonniert.',
        'nl-NL' => '{{ stockSubscriber.email }} heeft zich ingeschreven op een product.',
    ];

    public function getCreationTimestamp(): int
    {
        return 1785210121;
    }

    public function update(Connection $connection): void
    {
        $templateId = $connection->executeQuery(
            'SELECT LOWER(HEX(mail_template.id)) FROM mail_template
             INNER JOIN mail_template_type ON mail_template.mail_template_type_id = mail_template_type.id
             WHERE mail_template_type.technical_name = :name',
            ['name' => ZeobvGetNotified::NEW_SUBSCRIBER_MAIL_TEMPLATE_NAME]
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
        $path = __DIR__ . '/../Resources/views/email/' . $locale . '/' . ZeobvGetNotified::NEW_SUBSCRIBER_MAIL_TEMPLATE_NAME;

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
