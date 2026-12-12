<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress;

// In front of the imports, not behind them as in every other file: the scanner of the plugin
// directory looks for this line within the first fifty lines of a file, and the imports of
// this one are longer (WordPressPluginSourcesTest).
defined('ABSPATH') || exit;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Common\CookieVisitorState;
use Svenbluege\Component\Eventgallery\Site\Library\Common\SignOut;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\MethodRegistry;
use Svenbluege\Component\Eventgallery\Site\Library\Port\ApplicationInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\CsrfInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\DatesInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\DiskInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\DocumentInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\FeatureRegistryInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\FormControlsInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\GroupsInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\HttpClientInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\IdentityInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LanguagesInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\MailerInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\MemberAddressesInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\PageStylesInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\PathsInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\PlacementsInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\RecordsInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\SearchIndexInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\SettingsInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\TaxonomyInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\TaxonomyStoreInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\TextFilterInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\TranslatorInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\UrlBuilderInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\UsersInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\VideoToolInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\VisitorCookieInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\VisitorStateInterface;
use Svenbluege\Eventgallery\WordPress\Platform\Database\WpdbDriver;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressApplication;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressCsrf;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressDates;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressDisk;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressDocument;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressFeatures;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressFormControls;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressGroups;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressHttp;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressIdentity;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressLanguages;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressLogger;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressMailer;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressMemberAddresses;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressPageStyles;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressPaths;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressPlacements;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressRecords;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressSearchIndex;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressSettings;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressTaxonomy;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressTaxonomyStore;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressTextFilter;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressTranslator;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressUrlBuilder;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressUsers;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressVisitorCookie;
use Svenbluege\Eventgallery\WordPress\Setup\Schema;

/**
 * The start of Event Gallery on WordPress.
 *
 * The WordPress shell of the application: what the component with its controllers and views
 * is on Joomla. Today it is a skeleton - a plugin which installs, creates the tables of
 * Event Gallery, remembers its version and shows a system check - so that the build, the
 * test stack and Plugin Check have something to work on; the application moves in slice by
 * slice (source/documentation_internal/decisions/wordpress-edition.md).
 */
final class Plugin
{
    /** The option which holds the version whose installation steps have run. */
    public const VERSION_OPTION = 'eventgallery_version';

    /** The slug of the first page of Event Gallery in the backend, and of its menu. */
    public const MENU_SLUG = 'eventgallery';

    /** The command of WP-CLI: wp eventgallery (Cli\Command). */
    public const COMMAND = 'eventgallery';

    private static ?WpdbDriver $database = null;

    /** @var string[] the features of Extended the main file names (WordPressFeatures) */
    private static array $features = [];

    /**
     * What the main files of both plugins do alike, once the main file knows that this plugin
     * runs and that its libraries are there (architecture/wordpress-plugin.md, "The main file"):
     * the constants, the class loaders, the features, then boot().
     *
     * @param string   $mainFile the main file of the plugin which starts: eventgallery.php, or
     *                           eventgallery-extended.php of the paid plugin
     * @param string[] $features names of FeatureRegistryInterface::NAMES the plugin brings
     */
    public static function start(string $mainFile, array $features = []): void
    {
        $dir = \dirname($mainFile);

        define('EVENTGALLERY_PLUGIN_FILE', $mainFile);

        // The names the Joomla edition defines in admin/version.php; the shared code reads them.
        // The build fills the placeholders of every PHP file.
        define('EVENTGALLERY_VERSION', '7.0.0');
        define('EVENTGALLERY_DATE', '2026-12-12');
        define('EVENTGALLERY_VERSION_SHORTSHA', '8d1a361');
        // the version of the tables this build needs: the name of the newest SQL update
        define('EVENTGALLERY_DATABASE_VERSION', '7.0.0_2026-10-15');

        // The constants of the application the shared code reads (COM_EVENTGALLERY_*): the sizes of
        // the thumbnails, the limits, the names - what no platform decides. On Joomla the config.php
        // of the component loads the same file; the build copies it from there (build-manifest.json).
        require $dir . '/app/site/Library/constants.php';

        // A class of a prefix is the file below its folder, if it is there: the classes of the
        // WordPress shell (src/); the classes of the application, which the plugin shares with the
        // Joomla component under the names they have there (app/site/); the Library of the
        // backend, which the screens of the dashboard share with the backend of the component -
        // only the Library, not the controllers, models, tables and views of the Joomla backend;
        // the working classes of the standard payment, shipping and surcharge methods, under the
        // names of the Joomla plugins which the rows of the starting methods store (the method
        // registry answers them), with the fieldset of the provider beside them
        // (forms/fields.xml, AbstractMethod::loadFormFields()). The build copies all but src/
        // from the component (build-manifest.json).
        $folders = [
            'Svenbluege\\Eventgallery\\WordPress\\' => '/src/',
            'Svenbluege\\Component\\Eventgallery\\Site\\' => '/app/site/',
            'Svenbluege\\Component\\Eventgallery\\Administrator\\Library\\' => '/app/admin/Library/',
            'Svenbluege\\Plugin\\EventgalleryPayment\\Standard\\' => '/app/methods/pay/standard/src/',
            'Svenbluege\\Plugin\\EventgalleryShipping\\Standard\\' => '/app/methods/ship/standard/src/',
            'Svenbluege\\Plugin\\EventgallerySurcharge\\Standard\\' => '/app/methods/sur/standard/src/',
        ];
        self::loadClasses($folders, $dir);
        // ... and the working classes of the providers of the paid plugin, where it has them: the
        // free zip leaves out the class which names them
        if (class_exists(Platform\PaidMethods::class)) {
            self::loadClasses(Platform\PaidMethods::FOLDERS, $dir);
        }

        self::$features = $features;
        self::boot();
    }

    /**
     * A class loader per prefix: a class of the prefix is the file below its folder, if it is there.
     *
     * @param array<string, string> $folders the folders below the plugin by the prefix of the names
     */
    private static function loadClasses(array $folders, string $dir): void
    {
        foreach ($folders as $prefix => $folder) {
            spl_autoload_register(static function (string $class) use ($prefix, $folder, $dir): void {
                if (!str_starts_with($class, $prefix)) {
                    return;
                }

                $file = $dir . $folder . str_replace('\\', '/', substr($class, \strlen($prefix))) . '.php';
                if (is_file($file)) {
                    require $file;
                }
            });
        }
    }

    /**
     * The database as the shared code asks for it: the interface of the query builder,
     * answered through $wpdb (Platform\Database\WpdbDriver). One object per request, and
     * the one the container of the application hands out (registerServices()).
     */
    public static function database(): WpdbDriver
    {
        return self::$database ??= WpdbDriver::forSite();
    }

    /**
     * The tables of Event Gallery: what creates them and brings them to the version of this
     * build (Setup\Schema), from the SQL files in sql/.
     */
    public static function schema(): Schema
    {
        return new Schema(self::database(), \dirname(EVENTGALLERY_PLUGIN_FILE) . '/sql', EVENTGALLERY_DATABASE_VERSION);
    }

    /**
     * Whether an error says that a class of Event Gallery has not moved into the plugin yet,
     * and which class.
     *
     * The plugin shares its application with the Joomla component. The build takes every class
     * the code names, but for those its manifest expects to be missing (build-manifest.json): a
     * class which has come may still reach one of those by a name it reads at run time or in a
     * method the plugin does not call - an event which lies on Flickr is a class which comes with
     * Flickr, its name stands in the row of the event. Such a use ends as any use of a
     * class which does not exist, in PHP's Error "Class ... not found" - the class loader
     * looks for the file and does nothing else. Who catches that error at the edge of the
     * plugin - the command which lists the events, later the shortcode for the notice a
     * manager sees - asks here whether it is that case, and can say so in words: it is no
     * typing mistake, and nothing a site owner can repair.
     *
     * @return string|null the full name of the class of the application which is missing;
     *                     null for any other error
     */
    public static function notInThePlugin(\Throwable $error): ?string
    {
        // the classes of the component: the Library and its Joomla shell alike. PHP quotes the
        // name as the code wrote it - with a backslash in front for a name which came from a text
        $application = preg_quote('Svenbluege\\Component\\Eventgallery\\', '/');

        if ($error instanceof \Error && preg_match('/^(?:Class|Interface|Trait|Enum) "\\\\?(' . $application . '[^"]+)" not found$/', $error->getMessage(), $missing)) {
            return $missing[1];
        }

        return null;
    }

    /**
     * Whether the plugin takes videos: the paid plugin does, with its video tool
     * (Platform\FfmpegVideoTool). The free plugin gives a video no row, makes no thumbnail of a
     * row another edition wrote and has no video route.
     */
    public static function showsVideos(): bool
    {
        return Container::has(VideoToolInterface::class);
    }

    /** Whether an image is a video the plugin leaves out (showsVideos()). */
    public static function leavesOut(File $image): bool
    {
        return $image->isVideo() && !self::showsVideos();
    }

    public static function boot(): void
    {
        self::registerServices();
        WordPressTranslator::bringTranslations(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/languages');
        // before the version is remembered: what follows a change of the options also
        // follows an installation and an update
        WordPressSettings::register();
        self::rememberVersion();

        // The usual request ends here after one option WordPress has in memory: the tables
        // have the version of this build. Only otherwise - a new site, an update - the
        // database driver and the installer are loaded at all.
        if (get_option(Schema::VERSION_OPTION) !== EVENTGALLERY_DATABASE_VERSION) {
            self::schema()->ensure();
        }

        // A request for a thumbnail ends here, with the image: the services are registered
        // and the tables are there, and nothing else of the plugin or of WordPress is needed
        // (Thumbnails\ThumbnailRoute; the main file started the plugin early for it).
        if (Thumbnails\ThumbnailRoute::isAsked()) {
            Thumbnails\ThumbnailRoute::answer();
        }

        // In every request: the categories and the tags of the events, which a list of events
        // reads on the site and the term screens edit in the dashboard.
        Setup\Taxonomies::register();

        // In every request: the editor, the REST API and the excerpt of a post have to know
        // the shortcode as well as a page does.
        Frontend\Shortcodes::register();

        // In every request as well: the addresses below the pages which hold a list of events
        // or one event. Which shortcodes and blocks make a page such a placement is declared
        // here, by the code which brings them; WordPress learns the rules of the addresses on
        // init, reads the request on `wp`, and the registry follows every page which is saved.
        Addresses\PlacementRegistry::shortcode(Frontend\Shortcodes::EVENTS, 'events');
        Addresses\PlacementRegistry::readWith(Frontend\Shortcodes::EVENTS, [Frontend\EventsList::class, 'options']);
        // [eventgallery-categories] makes its page the page of the categories: the categories
        // below the category it starts at, their events and images have their addresses below it
        Addresses\PlacementRegistry::shortcode(Frontend\Shortcodes::CATEGORIES, 'categories');
        Addresses\PlacementRegistry::readWith(Frontend\Shortcodes::CATEGORIES, [Frontend\CategoriesList::class, 'options']);
        // [eventgallery event="..." mode="page"] makes its page the page of that event; every
        // other [eventgallery] is a tag in a text and no placement
        Addresses\PlacementRegistry::shortcode(Frontend\Shortcodes::EVENT, 'event', 'event', [Frontend\Shortcodes::class, 'isThePageOfAnEvent']);
        Addresses\PlacementRegistry::readWith(Frontend\Shortcodes::EVENT, [Frontend\EventDisplay::class, 'options']);
        // [eventgallery-access] makes its page the event access page: a placement which shows
        // no event, and below which nothing has an address
        Addresses\PlacementRegistry::shortcode(Frontend\Shortcodes::ACCESS, 'eventaccess');
        Addresses\PlacementRegistry::readWith(Frontend\Shortcodes::ACCESS, [Frontend\EventAccess::class, 'options']);
        // [eventgallery-cart] makes its page the cart page: a placement which shows no event
        // either, where "View cart" leads
        Addresses\PlacementRegistry::shortcode(Frontend\Shortcodes::CART, 'cart');
        Addresses\PlacementRegistry::readWith(Frontend\Shortcodes::CART, [Frontend\CartDisplay::class, 'options']);
        // [eventgallery-checkout] makes its page the checkout page, where the Checkout button of the cart leads
        Addresses\PlacementRegistry::shortcode(Frontend\Shortcodes::CHECKOUT, 'checkout');
        Addresses\PlacementRegistry::readWith(Frontend\Shortcodes::CHECKOUT, [Frontend\CheckoutDisplay::class, 'options']);
        // [eventgallery-orders] makes its page the orders page: the tracking form of a guest and the
        // orders of a member, where the link of an order mail leads
        Addresses\PlacementRegistry::shortcode(Frontend\Shortcodes::ORDERS, 'orders');
        Addresses\PlacementRegistry::readWith(Frontend\Shortcodes::ORDERS, [Frontend\OrdersDisplay::class, 'options']);

        // The blocks: the three shortcodes for the block editor, each rendered by its
        // shortcode. The block of a list makes its page a placement as the shortcode does,
        // the editor asks the routes of the REST API for the events it offers.
        Frontend\Blocks::register();
        // ... and the block of the latest images, where the plugin has it: the free zip leaves it out
        if (class_exists(Frontend\LatestImagesBlock::class)) {
            Frontend\LatestImagesBlock::register();
        }
        // ... and the block of the cart, the same way
        if (class_exists(Frontend\CartBlock::class)) {
            Frontend\CartBlock::register();
        }
        // The paid plugin updates itself from svenbluege.de with the Download ID: in every
        // request, as WordPress asks for updates in the cron, in WP-CLI and in the dashboard.
        // The free zip leaves it out (concepts/editions.md).
        if (class_exists(Update\Updater::class)) {
            Update\Updater::register();
        }
        // ... and the link to its licence page in its row on Plugins, the same way
        if (class_exists(Admin\LicenceScreens::class)) {
            Admin\LicenceScreens::register();
        }
        // ... and in the row of the free plugin the link to the comparison of the editions
        Admin\ExtendedOffer::register();
        Addresses\PlacementRegistry::block(Frontend\Blocks::EVENTS, 'events');
        Addresses\PlacementRegistry::readWith(Frontend\Blocks::EVENTS, [Frontend\Blocks::class, 'listOptions']);
        // ... the block of the categories the page of the categories, as its shortcode
        Addresses\PlacementRegistry::block(Frontend\Blocks::CATEGORIES, 'categories');
        Addresses\PlacementRegistry::readWith(Frontend\Blocks::CATEGORIES, [Frontend\Blocks::class, 'categoriesOptions']);
        // ... and the block of an event the page of that event, with the mode `page` as its shortcode
        Addresses\PlacementRegistry::block(Frontend\Blocks::EVENT, 'event', 'event', [Frontend\Shortcodes::class, 'isThePageOfAnEvent']);
        Addresses\PlacementRegistry::readWith(Frontend\Blocks::EVENT, [Frontend\Blocks::class, 'eventOptions']);
        // ... and the block of the event access page that page
        Addresses\PlacementRegistry::block(Frontend\Blocks::ACCESS, 'eventaccess');
        Addresses\PlacementRegistry::readWith(Frontend\Blocks::ACCESS, [Frontend\Blocks::class, 'accessOptions']);
        Rest\EventsRoute::register();
        // ... and the script of a gallery the route which counts the view of an image
        Rest\HitRoute::register();
        Rest\ShareRoute::register();
        // ... and the scripts of the cart the routes of the cart, and the address of their token,
        // which is answered on init outside the REST API
        Rest\CartRoute::register();
        Frontend\TokenAddress::register();
        // ... and the tools of the backend - sync, thumbnails, cache, upload - their routes, for
        // who may open the admin page and sends the nonce of the REST API
        Rest\AdminRoutes::register();
        // ... and the inline editor of the image list its two routes, for who may edit
        Rest\FileEditorRoute::register();
        Rest\OrderEditorRoute::register();
        // the connection check of a saved S3 account (S3AccountCheck.js, AccountConnections.js),
        // where the plugin has the S3 accounts: the free zip leaves them out
        if (class_exists(Rest\S3AccountCheckRoute::class)) {
            Rest\S3AccountCheckRoute::register();
        }
        // the connection check of a Flickr account and the albums of the event form, where the
        // plugin has the Flickr accounts: the free zip leaves them out
        if (class_exists(Rest\FlickrRoutes::class)) {
            Rest\FlickrRoutes::register();
        }
        // the three routes of the design editor, where the plugin has the page Design: the free
        // zip leaves it out
        if (class_exists(Rest\DesignRoute::class)) {
            Rest\DesignRoute::register();
        }
        // the dialog "Sold images" of the sales statistics (SalesStatistics.js)
        Rest\SalesStatisticsRoute::register();
        // ... and the downloads: an image, a purchased file, the ZIP and the thumbnails of an
        // order, answered on init outside the REST API as well
        Frontend\DownloadAddress::register();
        // ... and the return of a payment provider, answered on init the same way
        Frontend\PaymentReturnAddress::register();

        Addresses\PlacementRegistry::register();
        Addresses\Rules::register();
        Addresses\PageRequest::register();

        // No page cache keeps a page of an event with a password or for some roles.
        Frontend\PrivatePage::register();
        // The sign-out forgets the visitor state of the browser: the cart owner, the unlocked
        // events and the cookie. WordPress has one sign-in for the site and the dashboard.
        add_action('wp_logout', [SignOut::class, 'forgetTheVisitor'], 10, 0);
        // The pages behind those addresses: who answers the request of a page - the list of
        // events, the page of an event with its password form, the page of an image, the event access page -, and the moment its answer is
        // applied to the request (its status, its
        // redirect, its head). Two hooks; nothing is loaded before a request leads to a placement.
        Frontend\Pages::register();
        // The events in the sitemap of the site - of core, of Yoast SEO or of Rank Math,
        // whichever writes it. Hooks; no event is read before a sitemap is asked for.
        Sitemap\Sitemaps::register();

        // the exporter and the eraser of Event Gallery in the privacy tools of WordPress, which
        // call them in a request of the dashboard (wp-admin/admin-ajax.php)
        Admin\PrivacyTools::register();

        // the admin page of Event Gallery and its screens, with the dispatcher of their tasks
        if (is_admin()) {
            Admin\Screens::register();
        }

        // Only WP-CLI defines the constant: a request of the web never loads the command -
        // nor what it runs, the sync of the folders (Sync\FolderSync) and the making of the
        // thumbnails (Thumbnails\ThumbnailGenerator).
        if (\defined('WP_CLI') && \WP_CLI) {
            \WP_CLI::add_command(self::COMMAND, Cli\Command::class);
            \WP_CLI::add_command(self::COMMAND . ' page', Cli\PageCommand::class);
            \WP_CLI::add_command(self::COMMAND . ' option', Cli\OptionCommand::class);
            \WP_CLI::add_command(self::COMMAND . ' event', Cli\EventCommand::class);
            \WP_CLI::add_command(self::COMMAND . ' order', Cli\OrderCommand::class);
            // the transfer, where the plugin has it: the free zip leaves it out
            if (class_exists(Cli\TransferCommand::class)) {
                \WP_CLI::add_command(self::COMMAND . ' export', [Cli\TransferCommand::class, 'export']);
                \WP_CLI::add_command(self::COMMAND . ' import', [Cli\TransferCommand::class, 'import']);
            }
        }
    }

    /**
     * Tells the container of the application what WordPress provides. On Joomla the
     * component does this when it boots, and a class Platform\Defaults does it for code which
     * runs before; the plugin has this one way in.
     *
     * Today that is the database, under the name the factories of the application ask for,
     * the settings (Platform\WordPressSettings, one option of the site), the logs
     * (Platform\WordPressLogger, another one) and the folders of the images
     * (Platform\WordPressPaths, below the upload folder), the translator
     * (Platform\WordPressTranslator, the texts of the language files of the component, which
     * the build wrote into app/language), the identity (Platform\WordPressIdentity, the
     * current user), the groups (Platform\WordPressGroups: the roles of the site, and the key
     * which means everybody), the request (Platform\WordPressApplication: a page of the dashboard or
     * not), the text filter (Platform\WordPressTextFilter, the sanitising of WordPress), the
     * disk (Platform\WordPressDisk: the functions of WordPress which delete and move a file), the
     * addresses (Platform\WordPressUrlBuilder: the root and the base of the site, and the
     * address of an event, an image or a list below a placement page), the placements
     * (Platform\WordPressPlacements: the pages which hold a list of events or one event), the tags and the
     * categories of the events (Platform\WordPressTaxonomy and Platform\WordPressTaxonomyStore:
     * the terms of the two taxonomies of Setup\Taxonomies), the rules a template hands to the
     * page (Platform\WordPressPageStyles: inline styles of the stylesheet of the bundle), the
     * controls of a form field (Platform\WordPressFormControls: a field of the engine, through
     * wp_kses()) and
     * the records (Platform\WordPressRecords: the rows of an event, a cart, an order and the
     * entries of a list, written by the rules the application has for each). And the dates a visitor reads (Platform\WordPressDates: the date format, the time
     * zone and the language of the site). And the state of a visitor
     * (Common\CookieVisitorState over Platform\WordPressVisitorCookie: the events he unlocked
     * and his cart, in one signed cookie), and the document (Platform\WordPressDocument: what
     * a page says about itself, answered to the filters of the head of WordPress). And the protection of a form against a request
     * another site forged (Platform\WordPressCsrf: what the browser says about where the
     * request comes from, and no token). And the mails (Platform\WordPressMailer: wp_mail()), and
     * the address a member left at his last checkout (Platform\WordPressMemberAddresses: user meta),
     * the user accounts (Platform\WordPressUsers: the table of the users and get_userdata()), the
     * languages of a mail template (Platform\WordPressLanguages: the site language and the
     * language files of the plugin),
     * and the search index (Platform\WordPressSearchIndex: nothing to index).
     * Each service stands behind a closure: nothing is created before it is
     * asked for, so a usual request creates no database driver. Every port has its adapter.
     */
    private static function registerServices(): void
    {
        Container::setIfMissing(DatabaseInterface::class, static fn (): DatabaseInterface => self::database());
        Container::setIfMissing(SettingsInterface::class, static fn (): SettingsInterface => new WordPressSettings());
        Container::setIfMissing(LoggerInterface::class, static fn (): LoggerInterface => new WordPressLogger());
        Container::setIfMissing(PathsInterface::class, static fn (): PathsInterface => new WordPressPaths());
        Container::setIfMissing(IdentityInterface::class, static fn (): IdentityInterface => new WordPressIdentity());
        Container::setIfMissing(GroupsInterface::class, static fn (): GroupsInterface => new WordPressGroups());
        Container::setIfMissing(ApplicationInterface::class, static fn (): ApplicationInterface => new WordPressApplication());
        Container::setIfMissing(TextFilterInterface::class, static fn (): TextFilterInterface => new WordPressTextFilter());
        Container::setIfMissing(DiskInterface::class, static fn (): DiskInterface => new WordPressDisk());
        Container::setIfMissing(UrlBuilderInterface::class, static fn (): UrlBuilderInterface => new WordPressUrlBuilder());
        Container::setIfMissing(PlacementsInterface::class, static fn (): PlacementsInterface => new WordPressPlacements());
        Container::setIfMissing(TaxonomyInterface::class, static fn (): TaxonomyInterface => new WordPressTaxonomy());
        Container::setIfMissing(TaxonomyStoreInterface::class, static fn (): TaxonomyStoreInterface => new WordPressTaxonomyStore());
        Container::setIfMissing(PageStylesInterface::class, static fn (): PageStylesInterface => new WordPressPageStyles());
        Container::setIfMissing(FormControlsInterface::class, static fn (): FormControlsInterface => new WordPressFormControls());
        Container::setIfMissing(RecordsInterface::class, static fn (): RecordsInterface => new WordPressRecords());
        Container::setIfMissing(DatesInterface::class, static fn (): DatesInterface => new WordPressDates());
        Container::setIfMissing(DocumentInterface::class, static fn (): DocumentInterface => new WordPressDocument());
        // the cookie port: the visitor state is built from it, PayPal Checkout takes its secret
        Container::setIfMissing(VisitorCookieInterface::class, static fn (): VisitorCookieInterface => new WordPressVisitorCookie());
        Container::setIfMissing(VisitorStateInterface::class, static fn (): VisitorStateInterface => new CookieVisitorState(Container::get(VisitorCookieInterface::class)));
        Container::setIfMissing(CsrfInterface::class, static fn (): CsrfInterface => new WordPressCsrf());
        Container::setIfMissing(MailerInterface::class, static fn (): MailerInterface => new WordPressMailer());
        Container::setIfMissing(MemberAddressesInterface::class, static fn (): MemberAddressesInterface => new WordPressMemberAddresses());
        Container::setIfMissing(UsersInterface::class, static fn (): UsersInterface => new WordPressUsers());
        Container::setIfMissing(SearchIndexInterface::class, static fn (): SearchIndexInterface => new WordPressSearchIndex());
        // the features the main file names: the free plugin names none - they are absent, not locked
        Container::setIfMissing(FeatureRegistryInterface::class, static fn (): FeatureRegistryInterface => new WordPressFeatures(self::$features));
        Container::setIfMissing(HttpClientInterface::class, static fn (): HttpClientInterface => new WordPressHttp());
        // the videos of the paid plugin, where it has them (showsVideos())
        if (class_exists(Platform\FfmpegVideoTool::class)) {
            Container::setIfMissing(VideoToolInterface::class, static fn (): VideoToolInterface => new Platform\FfmpegVideoTool());
        }
        Container::setIfMissing(MethodRegistry::class, static function (): MethodRegistry {
            $registry = new MethodRegistry();
            // the providers of the paid plugin, where it has them
            if (class_exists(Platform\PaidMethods::class)) {
                Platform\PaidMethods::register($registry);
            }

            return $registry;
        });
        Container::setIfMissing(
            TranslatorInterface::class,
            static fn (): TranslatorInterface => new WordPressTranslator(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/app/language/site', \dirname(EVENTGALLERY_PLUGIN_FILE) . '/app/language/admin')
        );
        Container::setIfMissing(LanguagesInterface::class, static fn (): LanguagesInterface => new WordPressLanguages(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/app/language/site'));
    }

    /**
     * WordPress runs an activation hook when a plugin is activated, not when it is updated.
     * So the plugin compares what it stored with its own whenever it starts: here the
     * version of the plugin, for steps an update may need one day, and in boot() the
     * version of the tables.
     *
     * Two steps run with every installation and update. The role administrator gets the
     * capabilities of Event Gallery it lacks (Setup\Capabilities::grant()) - on plugins_loaded,
     * before WordPress determines the current user, so the menu is there in the same request; no
     * role loses one. And the deny files of the folder of the
     * thumbnails are brought in line with the option "thumbnails as files", as when the
     * option is saved (WordPressSettings::changed()). A version which wrote them otherwise, a
     * folder copied from another site: after the update the folder is closed or open as the
     * option says. What could not be done is said by the system check, which looks again -
     * and nothing which goes wrong in this step keeps the plugin from starting.
     */
    private static function rememberVersion(): void
    {
        if (get_option(self::VERSION_OPTION) !== EVENTGALLERY_VERSION) {
            update_option(self::VERSION_OPTION, EVENTGALLERY_VERSION, true);
            Setup\Capabilities::grant();

            try {
                WordPressSettings::changed();
            } catch (\Throwable $problem) {
                // the system check brings the folder in line, and says what it could not do
            }
        }
    }
}
