<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Port\LanguagesInterface;

defined('ABSPATH') || exit;

/**
 * The languages of a WordPress site for a mail template: the language of the site (Settings -
 * General - Site Language) and every language the plugin has a language file for - a mail is
 * written in the texts of the plugin, so these are the languages an order can come in.
 *
 * The name is the one PHP's intl extension gives the language in itself; without intl it is the
 * tag. No name is fetched from WordPress.org: a site on shared hosting may reach no network.
 */
final class WordPressLanguages implements LanguagesInterface
{
    /** A language tag as Joomla writes it and the build names the language files. */
    private const TAG = '/^[a-z]{2,3}-[A-Z]{2}$/';

    private string $folder;

    /**
     * @param string $folder the folder of the language files of the site, one <tag>.php per
     *                       language (as WordPressTranslator reads them)
     */
    public function __construct(string $folder)
    {
        $this->folder = rtrim($folder, '/\\');
    }

    public function all(): array
    {
        $languages = [];
        // the site speaks its language also where the locale has no country (ja)
        $site = self::asTag((string) get_locale());
        if ($site !== '') {
            $languages[$site] = self::name($site);
        }
        foreach (glob($this->folder . '/*.php') ?: [] as $file) {
            $tag = basename($file, '.php');
            if (preg_match(self::TAG, $tag) === 1) {
                $languages[$tag] = self::name($tag);
            }
        }
        ksort($languages, SORT_STRING);

        return $languages;
    }

    /** de_DE and de_DE_formal as de-DE. */
    private static function asTag(string $locale): string
    {
        $parts = explode('_', $locale);

        return isset($parts[1]) ? $parts[0] . '-' . $parts[1] : $parts[0];
    }

    private static function name(string $tag): string
    {
        if (!\class_exists(\Locale::class)) {
            return $tag;
        }
        $name = \Locale::getDisplayName($tag, $tag);

        return \is_string($name) && $name !== '' ? $name : $tag;
    }
}
