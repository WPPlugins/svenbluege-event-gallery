<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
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
use Svenbluege\Component\Eventgallery\Site\Library\Port\VisitorStateInterface;

defined('ABSPATH') || exit;

/**
 * The one place where the application looks up the services the platform provides.
 *
 * A service is registered under the name of its port (the interface) with a factory
 * closure or a ready instance, and created once on first use. The platform fills the
 * container when it starts the application - on Joomla the boot of the component, on
 * WordPress the start of the plugin. Code which runs before or outside that start - on
 * Joomla the unit tests, helpers/image.php, a plugin in another component's request -
 * gets the services of the platform on the first lookup which finds nothing, from the
 * class Platform\Defaults if the package has one. That fallback is the price of not
 * chasing every entry point during the migration
 * (documentation_internal/architecture/platform-abstraction.md).
 *
 * The container itself names no platform: it is the same file on Joomla and in the
 * WordPress plugin.
 *
 * The static shape is deliberate for now: the domain objects are reached through
 * the factories everywhere, and a service has to be reachable from a template with
 * the same effort as Text::_ was. Since stage 2 the factories, the managers and the
 * configuration are services of this container too (Services::register()); their
 * getInstance() is a shim over get().
 */
final class Container
{
    /** @var array<string, callable|object> */
    private static array $registered = [];

    /** @var array<string, object> */
    private static array $instances = [];

    private static bool $defaultsTried = false;

    /**
     * Registers a service. A closure is called once, on the first get(); an object
     * is handed out as it is. Registering a name again replaces the service.
     *
     * @param string          $id                the port, usually an interface name
     * @param callable|object $factoryOrInstance
     */
    public static function set(string $id, callable|object $factoryOrInstance): void
    {
        self::$registered[$id] = $factoryOrInstance;
        unset(self::$instances[$id]);
    }

    public static function has(string $id): bool
    {
        return isset(self::$registered[$id]);
    }

    /**
     * Drops the instance of a service, so that the next get() creates it again
     * from its factory. An object registered as the service itself stays.
     */
    public static function refresh(string $id): void
    {
        unset(self::$instances[$id]);
    }

    /**
     * Drops every instance of the given type, so that the next get() of each of
     * them creates it again from its factory. The registrations stay, and so does
     * an object registered as the service itself - a test fake survives. This is
     * what AbstractFactory::clear() needs after data changed in the database: the
     * caches of all factories are dropped, and nothing else.
     *
     * @param class-string $type
     */
    public static function refreshInstancesOf(string $type): void
    {
        foreach (self::$instances as $id => $instance) {
            if ($instance instanceof $type) {
                unset(self::$instances[$id]);
            }
        }
    }

    /**
     * Registers a service unless one is registered under the name already. The
     * registrations of the application and of the platform use it, so that a
     * fake a test put into the container is never replaced behind its back.
     */
    public static function setIfMissing(string $id, callable|object $factoryOrInstance): void
    {
        if (!isset(self::$registered[$id])) {
            self::set($id, $factoryOrInstance);
        }
    }

    /**
     * @template T of object
     * @param class-string<T>|string $id
     * @return T|object
     * @throws \RuntimeException when nothing is registered under the name
     */
    public static function get(string $id): object
    {
        if (isset(self::$instances[$id])) {
            return self::$instances[$id];
        }

        if (!isset(self::$registered[$id])) {
            self::registerDefaultsOnce();
            if (!isset(self::$registered[$id])) {
                throw new \RuntimeException('No service registered for ' . json_encode($id, Quoted::FLAGS));
            }
        }

        $entry = self::$registered[$id];
        // A closure or a plain callable (a function name, a [class, method] pair) is a
        // factory; any other object is the service itself, __invoke or not.
        $isFactory = $entry instanceof \Closure || (!\is_object($entry) && \is_callable($entry));
        $instance = $isFactory ? $entry() : $entry;
        if (!\is_object($instance)) {
            throw new \RuntimeException('The factory of ' . json_encode($id, Quoted::FLAGS) . ' did not return an object');
        }

        self::$instances[$id] = $instance;

        return $instance;
    }

    /**
     * Forgets every service. The unit tests use it between cases; the platform
     * registers its services again on the next lookup.
     */
    public static function reset(): void
    {
        self::$registered = [];
        self::$instances = [];
        self::$defaultsTried = false;
    }

    public static function translator(): TranslatorInterface
    {
        return self::get(TranslatorInterface::class);
    }

    public static function languages(): LanguagesInterface
    {
        return self::get(LanguagesInterface::class);
    }

    public static function urlBuilder(): UrlBuilderInterface
    {
        return self::get(UrlBuilderInterface::class);
    }

    public static function csrf(): CsrfInterface
    {
        return self::get(CsrfInterface::class);
    }

    public static function settings(): SettingsInterface
    {
        return self::get(SettingsInterface::class);
    }

    public static function logger(): LoggerInterface
    {
        return self::get(LoggerInterface::class);
    }

    public static function paths(): PathsInterface
    {
        return self::get(PathsInterface::class);
    }

    public static function identity(): IdentityInterface
    {
        return self::get(IdentityInterface::class);
    }

    public static function groups(): GroupsInterface
    {
        return self::get(GroupsInterface::class);
    }

    public static function users(): UsersInterface
    {
        return self::get(UsersInterface::class);
    }

    public static function records(): RecordsInterface
    {
        return self::get(RecordsInterface::class);
    }

    public static function application(): ApplicationInterface
    {
        return self::get(ApplicationInterface::class);
    }

    public static function textFilter(): TextFilterInterface
    {
        return self::get(TextFilterInterface::class);
    }

    public static function disk(): DiskInterface
    {
        return self::get(DiskInterface::class);
    }

    public static function taxonomy(): TaxonomyInterface
    {
        return self::get(TaxonomyInterface::class);
    }

    public static function taxonomyStore(): TaxonomyStoreInterface
    {
        return self::get(TaxonomyStoreInterface::class);
    }

    public static function placements(): PlacementsInterface
    {
        return self::get(PlacementsInterface::class);
    }

    public static function pageStyles(): PageStylesInterface
    {
        return self::get(PageStylesInterface::class);
    }

    public static function formControls(): FormControlsInterface
    {
        return self::get(FormControlsInterface::class);
    }

    public static function dates(): DatesInterface
    {
        return self::get(DatesInterface::class);
    }

    public static function visitorState(): VisitorStateInterface
    {
        return self::get(VisitorStateInterface::class);
    }

    public static function mailer(): MailerInterface
    {
        return self::get(MailerInterface::class);
    }

    public static function http(): HttpClientInterface
    {
        return self::get(HttpClientInterface::class);
    }

    public static function document(): DocumentInterface
    {
        return self::get(DocumentInterface::class);
    }

    public static function memberAddresses(): MemberAddressesInterface
    {
        return self::get(MemberAddressesInterface::class);
    }

    public static function searchIndex(): SearchIndexInterface
    {
        return self::get(SearchIndexInterface::class);
    }

    public static function features(): FeatureRegistryInterface
    {
        return self::get(FeatureRegistryInterface::class);
    }

    /** Only where the platform takes videos: ask has(VideoToolInterface::class) first. */
    public static function videoTool(): VideoToolInterface
    {
        return self::get(VideoToolInterface::class);
    }

    /**
     * The fallback described in the class comment: the application's own services
     * (Services) are always known, and where the package says which platform it runs on
     * (Platform\Defaults, the Joomla packages) the platform's are too, so a lookup before
     * the component booted registers them.
     */
    private static function registerDefaultsOnce(): void
    {
        if (self::$defaultsTried) {
            return;
        }
        self::$defaultsTried = true;

        Services::register();

        if (\class_exists(Platform\Defaults::class)) {
            Platform\Defaults::register();
        }
    }
}
