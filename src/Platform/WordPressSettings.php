<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Security;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Port\SettingsInterface;

defined('ABSPATH') || exit;

/**
 * The options of Event Gallery on WordPress: one option of the site which holds them all,
 * by the names they have on Joomla.
 *
 * One option and not one per setting: the application reads them as a whole
 * (Configuration\Main), WordPress loads the option with the others it loads at its start,
 * and a site which has saved nothing has no row for it - every setting then has the default
 * the configuration classes name. The screen which saves it comes with the backend (slice 5).
 *
 * Whoever writes the option - the command `wp eventgallery option set` (store()), later that
 * screen, `wp option update` - is followed by changed(): WordPress tells it of every change
 * of the option (register()). That is the one place where what depends on an option is
 * brought in line with it.
 */
final class WordPressSettings implements SettingsInterface
{
    /** The option which holds the settings, an array of name and value. */
    public const OPTION = 'eventgallery_settings';

    /** Lets WordPress tell changed() when the option is added, changed or deleted. */
    public static function register(): void
    {
        foreach (['add_option_', 'update_option_', 'delete_option_'] as $hook) {
            add_action($hook . self::OPTION, [self::class, 'changed'], 10, 0);
        }
    }

    /**
     * What follows a change of the options: the application reads them anew, and the deny
     * files of the folder of the thumbnails are written or removed as the option "thumbnails
     * as files" says now (Common\Security::thumbnailDenyFiles()). Calling it without a change
     * repairs a file which went missing; the plugin calls it once with every installation
     * and update (Plugin::rememberVersion()).
     *
     * @return array{written: string[], removed: string[], foreign: string[], failed: string[]}
     *         what became of the deny files
     */
    public static function changed(): array
    {
        Main::reset();

        return Security::thumbnailDenyFiles();
    }

    /** The whole option anew; what follows a change (changed()) runs through store(). */
    public function replace(array $options): void
    {
        self::store($options);
    }

    /**
     * Stores the settings, and says what became of the deny files of the folder of the
     * thumbnails - also when the settings are what they were, which WordPress does not
     * count as a change.
     *
     * @param array<string, mixed> $settings all of them, by name
     *
     * @return array{written: string[], removed: string[], foreign: string[], failed: string[]}
     */
    public static function store(array $settings): array
    {
        update_option(self::OPTION, $settings);

        return self::changed();
    }

    public function all(): Registry
    {
        $stored = get_option(self::OPTION, []);

        // Whatever stands in the option - a text, something another plugin wrote - a site
        // has settings or it has the defaults, never an error.
        return new Registry(\is_array($stored) ? $stored : []);
    }
}
