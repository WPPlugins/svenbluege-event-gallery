<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Mail;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\EmailTemplateManager;

defined('ABSPATH') || exit;

/**
 * What the form of an email template shows, on every platform: the template as the form opens it
 * (prefill()), its name in the title and the placeholders of every mail purpose. The model and the
 * view of Joomla and the screen of the WordPress plugin ask it. See
 * documentation_internal/concepts/mails.md, "The back end".
 */
final class EmailTemplateFormData
{
    /**
     * The template as the form opens it.
     *
     * A mail and a language which were asked for - by "Customise" of the overview, or by "Load
     * Default", which carries the mail and the language chosen in the form - take the place of the
     * stored ones: a key the installed version knows, a language which is `*` or a tag. Both only
     * pick a shipped file. Then an empty subject or body - a new template has neither - takes the
     * shipped default of the language, and Load Default replaces both with it. The demo data of the
     * mail comes along.
     *
     * @param object $item          the row: key, language, subject, body (null for a new one)
     * @param bool   $loadDefault   Load Default: subject and body become the shipped ones
     * @param string $requestedKey  the mail asked for; '' for none
     * @param string $requestedLanguage the language asked for; '' for none
     */
    public static function prefill(object $item, bool $loadDefault, string $requestedKey = '', string $requestedLanguage = ''): object
    {
        $manager = EmailTemplateManager::getInstance();

        $item->renderedSubject = '';
        $item->renderedBody = '';
        $item->demodata = [];

        if (\array_key_exists($requestedKey, $manager->getEmailtemplateKeys())) {
            $item->key = $requestedKey;
        }
        if (self::isLanguage($requestedLanguage)) {
            $item->language = $requestedLanguage;
        }

        if (!empty($item->key)) {
            // the shipped defaults exist per language, so the template of a language starts from
            // the default of that language
            $language = $item->language ?? null;

            if (trim((string) ($item->body ?? '')) === '' || $loadDefault) {
                $item->body = $manager->getDefaultBody($item->key, $language);
            }
            if (trim((string) ($item->subject ?? '')) === '' || $loadDefault) {
                $item->subject = $manager->getDefaultSubject($item->key, $language);
            }

            $item->demodata = $manager->getDemoData($item->key);
        }

        return $item;
    }

    /** Whether a text is a language a template can be for: all languages (`*`) or a tag (de-DE). */
    public static function isLanguage(string $language): bool
    {
        return $language === '*' || preg_match('/^[a-z]{2,3}-[A-Z]{2}$/', $language) === 1;
    }

    /**
     * The mail and the language, as the list names a template: "Order confirmation · de-DE",
     * "· All languages" for `*`. A mail the installed version does not know is its key.
     */
    public static function name(string $key, string $language): string
    {
        $translator = Container::translator();
        $label = (string) EmailTemplateManager::getInstance()->getEmailtemplateKeyDisplayName($key);
        $mail = $label !== '' ? $translator->t($label) : $key;
        $language = $language === '*' || $language === ''
            ? $translator->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_ALL_LANGUAGES')
            : $language;

        return $mail . ' · ' . $language;
    }

    /**
     * The placeholders of every mail purpose, for the reference below the form: the purpose can
     * be changed in the form, and the reference follows it.
     *
     * @return array<string, array> mail purpose => list of placeholder and example
     */
    public static function placeholders(): array
    {
        $manager = EmailTemplateManager::getInstance();
        $placeholders = [];
        foreach (array_keys($manager->getEmailtemplateKeys()) as $key) {
            $placeholders[$key] = $manager->getPlaceholders($key);
        }

        return $placeholders;
    }
}
