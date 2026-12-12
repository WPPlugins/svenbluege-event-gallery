<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

// The names the libraries have in the sources and on Joomla. The build moves the libraries
// into Svenbluege\Eventgallery\Vendor and rewrites these lines with them.
use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry;
use Svenbluege\Component\Eventgallery\Administrator\Library\SystemCheck\SupportText;
use Svenbluege\Component\Eventgallery\Administrator\Library\SystemCheck\SystemReport;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Security;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\AttemptLimit;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ImageMemory;
use Svenbluege\Eventgallery\WordPress\Addresses\Address;
use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;
use Svenbluege\Eventgallery\WordPress\Addresses\Rules;
use Svenbluege\Eventgallery\WordPress\Frontend\Shortcodes;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressGroups;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressLogger;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressTranslator;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * What Event Gallery needs from the site, and whether the site has it.
 *
 * The screen a site owner is asked for when something does not work, linked from the overview,
 * and the rows of `wp eventgallery status`. It checks what the application needs before any of it
 * runs here: the versions, the memory limit, the PHP extensions of the image pipeline, the
 * database and a place for the images. Each row has an id and says its check in words of the
 * language files of the backend (COM_EVENTGALLERY_SYSTEMCHECK_*). report() fills the report of
 * the shared template of the system check (concepts/system-check.md) with the rows.
 */
final class SystemCheck
{
    /** The PHP extensions the application needs. */
    private const EXTENSIONS = [
        'gd',        // thumbnails and watermarks
        'exif',      // the data of the camera in an image
        'fileinfo',  // the type of an uploaded file
        'mbstring',  // texts in every language
        'zip',       // the downloads of an order
        'curl',      // the payment providers
        'mysqli',    // the database
    ];

    /** The words of the rows: the language file of the backend, also outside of the admin page. */
    private static function t(string $key, mixed ...$args): string
    {
        return Container::translator()->t($key, ...$args);
    }

    /**
     * The rows in the words of the language file of the backend, wherever they are asked for -
     * the admin page, the command, a test.
     *
     * @return array<int, array{id: string, label: string, value: string, ok: bool}> one row per check
     */
    public static function rows(): array
    {
        $translator = Container::translator();

        return $translator instanceof WordPressTranslator ? $translator->withTheBackend(static fn (): array => self::checks()) : self::checks();
    }

    /**
     * @return array<int, array{id: string, label: string, value: string, ok: bool}>
     */
    private static function checks(): array
    {
        global $wp_version;

        $rows = [];

        $rows[] = [
            'id' => 'eventgallery',
            'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_EVENTGALLERY'),
            'value' => EVENTGALLERY_VERSION . ' (' . EVENTGALLERY_VERSION_SHORTSHA . ', ' . EVENTGALLERY_DATE . ')',
            'ok' => true,
        ];

        // "7.2-beta1" and a nightly count as their version
        $wordpress = (string) preg_replace('/[^0-9.].*$/', '', (string) $wp_version);
        $rows[] = [
            'id' => 'wordpress',
            'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_WORDPRESS'),
            'value' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_NEEDED', $wp_version, self::minimumWordPress()),
            'ok' => version_compare($wordpress, self::minimumWordPress(), '>='),
        ];

        $rows[] = [
            'id' => 'php',
            'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_PHP'),
            'value' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_NEEDED', PHP_VERSION, self::minimumPhp()),
            'ok' => version_compare(PHP_VERSION, self::minimumPhp(), '>='),
        ];

        // the thumbnails of a photo of 24 megapixels need about 130 MB (Helper\ImageMemory)
        $memory = (string) ini_get('memory_limit');
        $memoryLow = self::memoryLow();
        $memoryUnlimited = self::memoryUnlimited();
        $rows[] = [
            'id' => 'memory',
            'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_MEMORY_LIMIT'),
            'value' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_MEMORY', $memoryUnlimited ? self::t('COM_EVENTGALLERY_SYSTEMCHECK_MEMORY_NONE') : $memory,
                self::t($memoryLow ? 'COM_EVENTGALLERY_SYSTEMCHECK_MEMORY_LOW' : ($memoryUnlimited ? 'COM_EVENTGALLERY_SYSTEMCHECK_MEMORY_UNLIMITED' : 'COM_EVENTGALLERY_SYSTEMCHECK_MEMORY_OK'))),
            'ok' => !$memoryLow && !$memoryUnlimited,
        ];

        $database = Plugin::database();
        $rows[] = [
            'id' => 'database',
            'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_DATABASE'),
            'value' => $database->serverInfo() . ', ' . $database->charset(),
            // the tables of Event Gallery hold every language and emoji, and a query of the
            // query builder has to come back through $wpdb
            'ok' => $database->charset() === 'utf8mb4' && self::databaseAnswers(),
        ];

        $rows[] = self::tables();

        // without it no event password is compared and no report is taken (concepts/attempt-limits.md)
        $fault = AttemptLimit::tableFault();
        $rows[] = [
            'id' => 'attempts',
            'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_ATTEMPTS'),
            'value' => $fault === null ? self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_ATTEMPTS_OK') : self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_ATTEMPTS_FAILED', $fault),
            'ok' => $fault === null,
        ];

        foreach (self::EXTENSIONS as $extension) {
            $loaded = extension_loaded($extension);
            $rows[] = [
                'id' => 'extension-' . $extension,
                'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_EXTENSION', $extension),
                'value' => self::t($loaded ? 'COM_EVENTGALLERY_SYSTEMCHECK_ROW_LOADED' : 'COM_EVENTGALLERY_SYSTEMCHECK_ROW_MISSING'),
                'ok' => $loaded,
            ];
        }

        // the images of the events and their thumbnails will live below the uploads folder
        $uploads = wp_upload_dir(null, false);
        $writable = empty($uploads['error']) && wp_is_writable($uploads['basedir']);
        $rows[] = [
            'id' => 'uploads',
            'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_UPLOADS'),
            'value' => self::t($writable ? 'COM_EVENTGALLERY_SYSTEMCHECK_ROW_WRITABLE' : 'COM_EVENTGALLERY_SYSTEMCHECK_ROW_NOT_WRITABLE', $uploads['basedir']),
            'ok' => $writable,
        ];

        $rows[] = self::thumbnails();
        $rows[] = self::originals();

        $permalinks = (string) get_option('permalink_structure');
        $rows[] = [
            'id' => 'permalinks',
            'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_PERMALINKS'),
            // plain permalinks work: an event is then named by query variables (Addresses\Address)
            'value' => $permalinks !== '' ? $permalinks : self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_PERMALINKS_PLAIN'),
            'ok' => true,
        ];

        $rows[] = self::galleryPages();

        $rows[] = self::shopPages();

        $rows[] = self::roles();

        // the query builder and the registry, which the plugin brings in a namespace of its own
        $libraries = self::libraries();
        $rows[] = [
            'id' => 'libraries',
            'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_LIBRARIES'),
            'value' => $libraries !== [] ? implode(', ', $libraries) : self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_MISSING'),
            'ok' => $libraries !== [] && interface_exists(DatabaseInterface::class) && class_exists(Registry::class),
        ];

        return $rows;
    }

    /**
     * The tables of Event Gallery: whether those the plugin needs are there, and in which
     * version. What went wrong when they were created or updated stands here as well - the
     * installer does not try again on its own.
     *
     * @return array{id: string, label: string, value: string, ok: bool}
     */
    private static function tables(): array
    {
        $row = ['id' => 'tables', 'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_TABLES')];

        try {
            $state = Plugin::schema()->state();
        } catch (\Throwable $problem) {
            return $row + ['value' => $problem->getMessage(), 'ok' => false];
        }

        if ($state['error'] !== '') {
            return $row + ['value' => $state['error'], 'ok' => false];
        }

        if ($state['missing'] !== []) {
            return $row + ['value' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_TABLES_MISSING', implode(', ', $state['missing'])), 'ok' => false];
        }

        if ($state['version'] !== $state['wanted']) {
            $value = self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_TABLES_VERSION', $state['version'] !== '' ? $state['version'] : '?', $state['wanted']);

            return $row + ['value' => $value, 'ok' => false];
        }

        return $row + ['value' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_TABLES_OK', $state['tables'], $state['version']), 'ok' => true];
    }

    /**
     * How a thumbnail reaches a visitor, and whether the folder of the thumbnails is as the
     * site asks: closed for the web server, or open.
     *
     * By default Event Gallery sends a thumbnail itself and asks who may see the image
     * (Thumbnails\ThumbnailRoute); the files in the folder of the thumbnails are its cache, and
     * the files `.htaccess` and `web.config` keep the web server out of the folder. With the
     * option "thumbnails as files" the web server hands them out, and the two files are gone.
     * The row brings the files in line first, as saving the option does
     * (Common\Security::thumbnailDenyFiles()): one which went missing is written again here.
     * It names a file it could not write or remove, and one in the folder which Event Gallery
     * did not write and therefore leaves alone.
     *
     * Then it asks the site for a thumbnail file, as a stranger would, and says what came
     * back - the files are only obeyed by a web server which reads them, and nginx reads
     * neither. Closed and handed out all the same is a fault; so is open and refused.
     *
     * @return array{id: string, label: string, value: string, ok: bool}
     */
    private static function thumbnails(): array
    {
        $label = self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_THUMBNAILS');
        $row = static fn (string $value, bool $ok): array => ['id' => 'thumbnails', 'label' => $label, 'value' => $value, 'ok' => $ok];
        $asFiles = Main::getInstance()->getImage()->doUsePrecalculatedThumbnailsForLocalFiles();

        $denyFiles = Security::thumbnailDenyFiles();
        $notes = '';
        if ($denyFiles[Security::FAILED] !== []) {
            $could = $asFiles ? 'COM_EVENTGALLERY_SYSTEMCHECK_ROW_THUMBNAILS_NOT_REMOVED' : 'COM_EVENTGALLERY_SYSTEMCHECK_ROW_THUMBNAILS_NOT_WRITTEN';
            $notes .= ' ' . self::t($could, implode(', ', $denyFiles[Security::FAILED]));
        }
        if ($denyFiles[Security::FOREIGN] !== []) {
            $notes .= ' ' . self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_THUMBNAILS_FOREIGN', implode(', ', $denyFiles[Security::FOREIGN]));
        }
        $failed = $denyFiles[Security::FAILED] !== [];

        $sent = self::t($asFiles ? 'COM_EVENTGALLERY_SYSTEMCHECK_ROW_THUMBNAILS_AS_FILES' : 'COM_EVENTGALLERY_SYSTEMCHECK_ROW_THUMBNAILS_SENT');
        $paths = Container::paths();
        $probe = self::anImageBelow($paths->thumbnails());
        if ($probe === null) {
            return $row($sent . ($notes !== '' ? '.' . $notes : ''), !$failed);
        }

        [$status, $problem] = self::askedByAddress($paths->thumbnailsUrl() . '/' . $probe);
        if ($status === 0) {
            return $row(self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_THUMBNAILS_UNTESTED', $sent, $problem) . $notes, !$failed);
        }

        if ($asFiles) {
            if ($status !== 200) {
                return $row(self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_THUMBNAILS_REFUSED', $sent, $paths->thumbnailsUrl() . '/' . $probe, $status) . $notes, false);
            }

            return $row($sent . ($notes !== '' ? '.' . $notes : ''), !$failed);
        }

        if ($status === 200) {
            return $row(self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_THUMBNAILS_READABLE', $sent, $paths->thumbnailsUrl() . '/' . $probe) . $notes, false);
        }

        return $row(self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_THUMBNAILS_CLOSED', $sent, $status) . ($notes !== '' ? '.' . $notes : ''), !$failed);
    }

    /**
     * Whether the images as they were uploaded can be read by their address.
     *
     * The option "Protect Files" of Joomla (use_htacces_to_protect_original_files, on unless
     * the site switched it off) makes the sync write `.htaccess` and `web.config` into the
     * folders of the images. That is a protection on Apache, LiteSpeed and IIS, and none on
     * nginx, which reads neither file. So the row does not look for the files: it asks the
     * site for an image of an event, as a stranger would, and says what came back.
     *
     * @return array{id: string, label: string, value: string, ok: bool}
     */
    private static function originals(): array
    {
        $label = self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_ORIGINALS');
        $row = static fn (string $value, bool $ok): array => ['id' => 'originals', 'label' => $label, 'value' => $value, 'ok' => $ok];

        if (!Main::getInstance()->getImage()->doUseHtaccessToProtectOriginalFiles()) {
            return $row(self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_ORIGINALS_OPEN'), true);
        }

        $paths = Container::paths();
        $probe = self::anImageBelow($paths->images());
        if ($probe === null) {
            return $row(self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_ORIGINALS_NO_IMAGE'), true);
        }

        $address = $paths->imagesUrl() . '/' . $probe;
        [$status, $problem] = self::askedByAddress($address);
        if ($status === 0) {
            return $row(self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_ORIGINALS_UNTESTED', $problem), true);
        }
        if ($status === 200) {
            return $row(self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_ORIGINALS_READABLE', $address, 'wp ' . Plugin::COMMAND . ' sync'), false);
        }

        return $row(self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_ORIGINALS_CLOSED', $status), true);
    }

    /**
     * An image in a folder of an event, to ask the web server for: the first one found.
     *
     * @param string $root the folder which holds a folder per event, with a separator at its end
     *
     * @return string|null the folder and the file as a piece of an address, or null without one
     */
    private static function anImageBelow(string $root): ?string
    {
        foreach (glob($root . '*', GLOB_ONLYDIR) ?: [] as $folder) {
            foreach (scandir($folder) ?: [] as $file) {
                // what the deny files name: the web server is asked for nothing else
                if (preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $file) === 1 && is_file($folder . '/' . $file)) {
                    return rawurlencode(basename($folder)) . '/' . rawurlencode($file);
                }
            }
        }

        return null;
    }

    /**
     * Asks this site for a file by its address, as a visitor who is not signed in.
     *
     * @return array{0: int, 1: string} the status of the answer, or 0 and what went wrong
     */
    private static function askedByAddress(string $address): array
    {
        $response = wp_remote_head($address, [
            'timeout' => 5,
            'redirection' => 0,
            'cookies' => [],
        ]);
        if (is_wp_error($response)) {
            return [0, $response->get_error_message()];
        }

        return [(int) wp_remote_retrieve_response_code($response), ''];
    }

    /**
     * The placement pages: the pages below which events have their addresses
     * (Addresses\PlacementRegistry).
     *
     * A site without one is no fault - a site may show its events with [eventgallery] in its
     * posts alone -, so the row says how to get one and stays OK. What is a fault: a page of
     * the site which the addresses of the events hide. Below a placement page the path
     * `event/` belongs to Event Gallery (decision D13), and below the page of the categories
     * `category/` as well, so a page with such a slug directly below such a page - or at the top
     * of the site, when the placement is the front page - cannot be opened any more. Where
     * permalinks are plain nothing is hidden.
     *
     * @return array{id: string, label: string, value: string, ok: bool}
     */
    private static function galleryPages(): array
    {
        $label = self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_PAGES');

        // the pages which show events; the event access page shows none and has nothing below it
        $pages = array_filter(PlacementRegistry::pages(), [PlacementRegistry::class, 'hasAddressesBelow']);
        if ($pages === []) {
            return [
                'id' => 'pages',
                'label' => $label,
                'value' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_PAGES_NONE', '[' . Shortcodes::EVENTS . ']', 'wp ' . Plugin::COMMAND . ' page create'),
                'ok' => true,
            ];
        }

        $found = [];
        $hidden = [];
        $pretty = (string) get_option('permalink_structure') !== '';
        foreach ($pages as $id => $placement) {
            $found[] = get_the_title($id) . ' (' . Address::url($id) . ')';

            $path = Rules::path($id, $placement);
            $markers = $placement['view'] === 'categories' ? [Address::EVENT, Address::CATEGORY] : [Address::EVENT];
            foreach ($pretty ? $markers : [] as $marker) {
                $shadowed = get_page_by_path(($path === '' ? '' : $path . '/') . $marker);
                if ($shadowed instanceof \WP_Post && $shadowed->post_status === 'publish') {
                    $hidden[] = get_the_title($shadowed) . ' (' . $shadowed->ID . ')';
                }
            }
        }

        if ($hidden !== []) {
            $value = self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_PAGES_HIDDEN', implode(', ', $found), implode(', ', $hidden));

            return ['id' => 'pages', 'label' => $label, 'value' => $value, 'ok' => false];
        }

        return ['id' => 'pages', 'label' => $label, 'value' => implode(', ', $found), 'ok' => true];
    }

    /**
     * The pages of the shop - cart, checkout, orders: the id of each, or that it is missing or not
     * published (Admin\ShopPages). It is a fault only while the shop is on (`use_cart`): a site
     * which does not sell needs none, and a draft is no page buyers can open. The value then says
     * where to make the pages.
     *
     * @return array{id: string, label: string, value: string, ok: bool}
     */
    private static function shopPages(): array
    {
        $found = [];
        $lacking = false;
        foreach (array_keys(ShopPages::SHORTCODES) as $kind) {
            $title = self::t(ShopPages::TITLE_KEYS[$kind]);
            $page = ShopPages::pageOf($kind);
            if ($page === null) {
                $found[] = self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_SHOPPAGES_MISSING', $title);
                $lacking = true;
            } elseif ($page->post_status !== 'publish') {
                $found[] = self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_SHOPPAGES_DRAFT', $title, $page->ID);
                $lacking = true;
            } else {
                $found[] = self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_SHOPPAGES_FOUND', $title, $page->ID);
            }
        }
        $selling = Main::getInstance()->getCart()->doUseCart();

        return [
            'id' => 'shoppages',
            'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_SHOPPAGES'),
            'value' => implode(', ', $found) . ($lacking && $selling ? '. ' . self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_SHOPPAGES_CREATE') : ''),
            'ok' => !$lacking || !$selling,
        ];
    }

    /**
     * The roles of the site, which are the groups an event can be limited to
     * (Platform\WordPressGroups, decision D18).
     *
     * Two names are not roles to Event Gallery: `1` is everybody, and `registered` is
     * everybody who is signed in. A site which has a role of such a name - or of a name which
     * is a number of the value 1 - cannot limit an event to it: the event would be open to
     * everybody, or to everybody who is signed in. That is a fault the site owner has to know.
     *
     * @return array{id: string, label: string, value: string, ok: bool}
     */
    private static function roles(): array
    {
        $label = self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_ROLES');
        $shadowed = WordPressGroups::shadowedRoles();

        if ($shadowed === []) {
            return [
                'id' => 'roles',
                'label' => $label,
                'value' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_ROLES_OK', \count(wp_roles()->roles)),
                'ok' => true,
            ];
        }

        $said = [];
        foreach ($shadowed as $role => $key) {
            $said[] = self::t($key === WordPressGroups::REGISTERED ? 'COM_EVENTGALLERY_SYSTEMCHECK_ROW_ROLES_REGISTERED' : 'COM_EVENTGALLERY_SYSTEMCHECK_ROW_ROLES_EVERYBODY', $role);
        }

        return [
            'id' => 'roles',
            'label' => $label,
            'value' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_ROLES_SHADOWED', implode('; ', $said)),
            'ok' => false,
        ];
    }

    /** Whether the memory limit of PHP is below the 256 MB large photos need (Helper\ImageMemory). */
    private static function memoryLow(): bool
    {
        $limit = ImageMemory::limitBytes();

        return $limit !== -1 && $limit < ImageMemory::RECOMMENDED_BYTES;
    }

    /**
     * No limit at all: on a host which caps the account, one request can take everything
     * (Helper\ImageMemory). The command line has none by design and cannot see the one of the
     * web server, so `wp eventgallery status` says nothing about it.
     */
    private static function memoryUnlimited(): bool
    {
        return PHP_SAPI !== 'cli' && ImageMemory::limitBytes() === -1;
    }

    /**
     * The report the shared template of the system check prints (Library\SystemCheck\
     * SystemReport): a problem per failed row, the tiles - Event Gallery, PHP with WordPress, the
     * memory limit -, the rows, the options of the screen of the options (the settings port, else the
     * default of the form, Admin\OptionsScreen) without their secrets, the entries
     * of the logs of the plugin (Platform\WordPressLogger) and the text for support, without the
     * folder of WordPress (ABSPATH). No database checks and no installed parts: the tables are a
     * row, and the plugin is one part.
     */
    public static function report(): SystemReport
    {
        $translator = Container::translator();

        return $translator instanceof WordPressTranslator ? $translator->withTheBackend(static fn (): SystemReport => self::fill()) : self::fill();
    }

    private static function fill(): SystemReport
    {
        global $wp_version;

        $report = new SystemReport();
        $report->rows = self::checks();
        foreach ($report->rows as $row) {
            if (!$row['ok']) {
                $report->problems[] = self::t('COM_EVENTGALLERY_SYSTEMCHECK_PROBLEM_ROW', $row['label'], $row['value']);
            }
        }
        $report->fineDetail = self::t('COM_EVENTGALLERY_SYSTEMCHECK_FINE_ROWS', \count($report->rows));

        $memory = (string) ini_get('memory_limit');
        $memoryLow = self::memoryLow();
        $memoryUnlimited = self::memoryUnlimited();
        $report->tiles = [
            ['id' => 'version', 'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_ROW_EVENTGALLERY'), 'value' => EVENTGALLERY_VERSION,
                'detail' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_BUILD', EVENTGALLERY_VERSION_SHORTSHA)],
            ['id' => 'php', 'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_PHPVERSION'), 'value' => PHP_VERSION,
                'detail' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_WORDPRESS', (string) $wp_version)],
            ['id' => 'memory', 'label' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_MEMORY_LIMIT'), 'value' => $memoryUnlimited ? self::t('COM_EVENTGALLERY_SYSTEMCHECK_MEMORY_NONE') : $memory,
                'status' => $memoryLow || $memoryUnlimited ? ['class' => 'bg-warning text-dark', 'text' => self::t($memoryLow ? 'COM_EVENTGALLERY_SYSTEMCHECK_LOW' : 'COM_EVENTGALLERY_SYSTEMCHECK_MEMORY_NONE')] : ['class' => 'bg-success', 'text' => self::t('COM_EVENTGALLERY_SYSTEMCHECK_OK')],
                'note' => self::t($memoryLow ? 'COM_EVENTGALLERY_SYSTEMCHECK_MEMORY_LOW' : ($memoryUnlimited ? 'COM_EVENTGALLERY_SYSTEMCHECK_MEMORY_UNLIMITED' : 'COM_EVENTGALLERY_SYSTEMCHECK_MEMORY_OK')),
                'apart' => false],
        ];

        // the options of the screen of the options: what the site stored, else the default of a site which never set it
        $options = Container::settings()->all()->toArray() + OptionsScreen::defaults();
        $report->optionsText = implode("\n", SupportText::optionLines($options, self::t('COM_EVENTGALLERY_SYSTEMCHECK_HIDDEN')));
        $report->versionsText = implode("\n", [
            'Event Gallery: ' . EVENTGALLERY_VERSION . ' (build ' . EVENTGALLERY_VERSION_SHORTSHA . ', ' . EVENTGALLERY_DATE . ')',
            'PHP: ' . PHP_VERSION,
            'WordPress: ' . (string) $wp_version,
            'Memory limit: ' . $memory,
        ]);
        $report->logs = self::logs();
        $report->logLines = WordPressLogger::ENTRIES;
        $report->supportText = SupportText::of($report, ABSPATH);

        return $report;
    }

    /**
     * The entries of every log of the plugin, newest first, as lines in the columns of Joomla's
     * log files - the moment, the level, the client (none here), the log, the message - which the
     * text for support reads (SupportText::lines()).
     *
     * @return array<string, string[]> by the name of the log
     */
    private static function logs(): array
    {
        $logger = Container::logger();
        if (!$logger instanceof WordPressLogger) {
            return [];
        }

        $logs = [];
        foreach ($logger->logs() as $log) {
            $lines = [];
            foreach (array_reverse($logger->entries($log)) as $entry) {
                $lines[] = gmdate('Y-m-d\TH:i:s+00:00', (int) $entry['time']) . "\t" . strtoupper((string) $entry['level']) . "\t\t" . $log . "\t" . preg_replace('/\s+/', ' ', (string) $entry['message']);
            }
            $logs[$log] = $lines;
        }
        ksort($logs);

        return $logs;
    }

    /**
     * Whether a query built by the query builder runs through the driver of the plugin and
     * comes back as the number it asked for.
     */
    private static function databaseAnswers(): bool
    {
        try {
            $database = Plugin::database();

            return $database->setQuery($database->getQuery(true)->select('1'))->loadResult() === 1;
        } catch (\Throwable $problem) {
            return false;
        }
    }

    /**
     * The libraries the plugin bundles, as Composer listed them when the plugin was built.
     *
     * @return string[] "name version", sorted by name
     */
    public static function libraries(): array
    {
        $installedFile = dirname(EVENTGALLERY_PLUGIN_FILE) . '/vendor-prefixed/composer/installed.php';
        if (!is_file($installedFile)) {
            return [];
        }

        $installed = require $installedFile;
        $root = $installed['root']['name'] ?? '';

        $libraries = [];
        foreach ($installed['versions'] ?? [] as $name => $package) {
            if ($name !== $root && isset($package['pretty_version'])) {
                $libraries[] = $name . ' ' . ltrim((string) $package['pretty_version'], 'v');
            }
        }
        sort($libraries);

        return $libraries;
    }

    /** The WordPress version of the plugin header. */
    public static function minimumWordPress(): string
    {
        return self::header('RequiresWP');
    }

    /** The PHP version of the plugin header. */
    public static function minimumPhp(): string
    {
        return self::header('RequiresPHP');
    }

    /**
     * A value of the header of the main file: the one place which states what the plugin needs.
     */
    private static function header(string $name): string
    {
        static $headers = null;

        if ($headers === null) {
            $headers = get_file_data(EVENTGALLERY_PLUGIN_FILE, [
                'RequiresWP' => 'Requires at least',
                'RequiresPHP' => 'Requires PHP',
            ]);
        }

        return (string) ($headers[$name] ?? '');
    }
}
