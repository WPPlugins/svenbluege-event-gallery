<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Design;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * Where the theme of the site is kept: one row of #__eventgallery_design, the theme as the JSON
 * of ThemeFile. A table and not an option of the component: Joomla's form of the options drops a
 * key it has no field for, and the table is the same on WordPress (decisions/design-editor.md).
 *
 * Every edition reads it - a theme saved with Extended stays on the site after a change to
 * Core -; only the editor of Extended writes it. Reading carries a theme of an older release
 * over (ThemeFile), and the style is derived anew on every request, so it always names the tokens
 * of the release which runs.
 */
final class ThemeStore
{
    public const TABLE = '#__eventgallery_design';
    private const ROW = 1;

    private static ?Theme $theme = null;

    /** The theme of the site; the standard theme if none was saved or the stored one does not read. */
    public static function load(): Theme
    {
        if (self::$theme !== null) {
            return self::$theme;
        }

        self::$theme = Theme::standard();
        $json = self::storedJson();
        if ($json !== null) {
            $reading = ThemeFile::read(json_decode($json, true), self::version());
            if ($reading->theme !== null) {
                self::$theme = $reading->theme;
            }
        }

        return self::$theme;
    }

    /** The style a page loads after the stylesheet of the frontend; '' for a site without a theme. */
    public static function style(): string
    {
        return ThemeStyle::css(self::load());
    }

    public static function save(Theme $theme): void
    {
        $db = Container::get(DatabaseInterface::class);
        $json = json_encode(ThemeFile::write($theme, self::version()), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $modified = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $row = self::ROW;

        $db->setQuery($db->getQuery(true)->delete($db->quoteName(self::TABLE))->where($db->quoteName('id') . ' = :id')->bind(':id', $row, ParameterType::INTEGER))->execute();
        $db->setQuery(
            $db->getQuery(true)
                ->insert($db->quoteName(self::TABLE))
                ->columns([$db->quoteName('id'), $db->quoteName('theme'), $db->quoteName('modified')])
                ->values(':id, :theme, :modified')
                ->bind(':id', $row, ParameterType::INTEGER)
                ->bind(':theme', $json)
                ->bind(':modified', $modified)
        )->execute();

        self::$theme = $theme;
    }

    /** Forgets the theme of this request, so the next load() reads the table again. */
    public static function forget(): void
    {
        self::$theme = null;
    }

    /** The version of Event Gallery whose tokens a written theme names. */
    public static function version(): string
    {
        return defined('EVENTGALLERY_VERSION') ? (string) EVENTGALLERY_VERSION : '';
    }

    /** The stored theme as the data of its file, null for a site which saved none. */
    public static function stored(): ?array
    {
        $json = self::storedJson();
        if ($json === null) {
            return null;
        }
        $data = json_decode($json, true);

        return \is_array($data) ? $data : null;
    }

    private static function storedJson(): ?string
    {
        try {
            $db = Container::get(DatabaseInterface::class);
            $row = self::ROW;
            $json = $db->setQuery(
                $db->getQuery(true)
                    ->select($db->quoteName('theme'))
                    ->from($db->quoteName(self::TABLE))
                    ->where($db->quoteName('id') . ' = :id')
                    ->bind(':id', $row, ParameterType::INTEGER)
            )->loadResult();
        } catch (\RuntimeException $e) {
            // a site whose update has not created the table yet looks as before
            return null;
        }

        return is_string($json) && $json !== '' ? $json : null;
    }
}
