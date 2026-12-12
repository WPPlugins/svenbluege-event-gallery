<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * What the application needs from the platform to translate a language key.
 *
 * The keys are the INI keys of the language files (COM_EVENTGALLERY_*); the
 * platform decides where the translations come from. On Joomla this is
 * Text::_ / Text::sprintf / Text::plural; see Platform\Joomla\JoomlaTranslator.
 */
interface TranslatorInterface
{
    /**
     * Translates a key. With arguments the translation is a sprintf format.
     *
     * @param string $key
     * @param mixed  ...$args
     * @return string the translation, or the key when there is none
     */
    public function t(string $key, mixed ...$args): string;

    /**
     * Translates a key which depends on a count (KEY, KEY_0, KEY_1, KEY_MORE ...).
     *
     * @param string $key
     * @param int    $count
     * @param mixed  ...$args
     * @return string
     */
    public function plural(string $key, int $count, mixed ...$args): string;

    /**
     * @param string $key
     * @return bool whether a translation exists for the key
     */
    public function has(string $key): bool;

    /**
     * @return string the language tag of the current language, e.g. en-GB
     */
    public function tag(): string;

    /**
     * @return string the language tag of the language of the site: what a text of an event or
     *                an image is shown in which has none for the current language
     */
    public function defaultTag(): string;

    /**
     * The languages a text of the site can be written in: a localizable field of the backend
     * holds one text per language and shows one input per language.
     *
     * @return string[] the language tags of the languages of the site, the default language
     *                  (defaultTag()) first, the others by their tag; one tag for a site with
     *                  one language
     */
    public function languages(): array;

    /**
     * Runs something with the texts of the site in another language, and puts the language
     * before it back whatever happens: the data of a mail about an order is put together in the
     * language of the order, also where the request has another one (the backend of an
     * administrator, a command).
     *
     * A tag which is no language tag (null, '', '*'), the current language and a language the
     * site does not have run the callback in the current language - with the texts of the site,
     * which the backend of a platform may not have loaded yet.
     *
     * @param string|null $tag the language, e.g. de-DE
     * @param callable    $callback
     * @return mixed what the callback returns
     */
    public function inLanguage(?string $tag, callable $callback): mixed;
}
