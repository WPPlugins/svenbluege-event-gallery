<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Methods;

defined('ABSPATH') || exit;

/**
 * Which working class answers a class name stored in the row of a method, which language the
 * class brings, and which classes a new method of a kind may take (concepts/payment-and-shipping-methods.md,
 * "The registry").
 *
 * The rows of the starting methods store the class names of the standard plugins of Joomla, and
 * a shop moved between Joomla and WordPress keeps them: one name per class on both platforms.
 * A registered name answers with its class; the method factories ask the registry first and
 * fall back to the stored name as a class itself, so the other plugins of Joomla and the plugins
 * of other vendors keep working. A name nobody answers stays the stand-in of its kind.
 *
 * `language` is the language file of the class: its title and the labels of its form. None of
 * the three standard classes has a key the site asks for. A platform which has to prepare
 * something before the class is used - on Joomla the plugin is booted - passes a callable
 * which gets the stored name; it runs once per name.
 *
 * Every entry has a kind: pay, ship or sur, the folder `eventgallery_<kind>` of its plugins. The
 * providers of a kind (providersOf()) are the classes the select of a new method offers and the
 * only ones its save takes. A platform with plugins of its own - Joomla, whose enabled plugins of
 * the folder bring their working classes - passes a callable which answers them; without one the
 * registry answers the classes of its entries of the kind.
 *
 * The options of a stored name (optionsOf()) are what the platform keeps for the class outside
 * the row of the method - on Joomla the parameters of its plugin. A platform without such
 * options passes no callable, and every class takes its defaults.
 */
final class MethodRegistry
{
    /** The standard classes of the free plugins: stored name => language file and kind. */
    private const STANDARD = [
        'Svenbluege\Plugin\EventgalleryPayment\Standard\Workingclass\Standard' => ['plg_eventgallery_pay_standard', 'pay'],
        'Svenbluege\Plugin\EventgalleryShipping\Standard\Workingclass\Standard' => ['plg_eventgallery_ship_standard', 'ship'],
        'Svenbluege\Plugin\EventgallerySurcharge\Standard\Workingclass\Standard' => ['plg_eventgallery_sur_standard', 'sur'],
    ];

    /** The kinds of the methods: payment, shipping, surcharge. */
    public const KINDS = ['pay', 'ship', 'sur'];

    /** @var array<string, array{class: string, language: string, kind: string}> */
    private array $entries = [];

    /** @var array<string, true> */
    private array $prepared = [];

    /** @var (callable(string): void)|null */
    private $prepare;

    /** @var (callable(string): string[])|null */
    private $providers;

    /** @var (callable(string): array<string, mixed>)|null */
    private $options;

    /** @var array<string, array<string, mixed>> the options of a stored name, once asked */
    private array $optionsOf = [];

    /**
     * @param (callable(string): void)|null       $prepare   what the platform does before a registered class is used
     * @param (callable(string): string[])|null   $providers the classes of the providers of a folder
     *                                                       (eventgallery_pay ...) on the platform
     * @param (callable(string): array<string, mixed>)|null $options the options of a stored name on the platform
     */
    public function __construct(?callable $prepare = null, ?callable $providers = null, ?callable $options = null)
    {
        $this->prepare = $prepare;
        $this->providers = $providers;
        $this->options = $options;
        foreach (self::STANDARD as $name => [$language, $kind]) {
            $this->register($name, $name, $language, $kind);
        }
    }

    /**
     * @param string $kind pay, ship or sur; '' for a class which is no provider of a new method
     */
    public function register(string $name, string $class, string $language, string $kind = ''): void
    {
        $this->entries[$name] = ['class' => $class, 'language' => $language, 'kind' => $kind];
    }

    /** @return string[] the stored names the registry answers */
    public function names(): array
    {
        return array_keys($this->entries);
    }

    /** The class of a stored name, null when the registry does not know the name. */
    public function classOf(string $name): ?string
    {
        return $this->entries[$name]['class'] ?? null;
    }

    /** The language file of a stored name, null when the registry does not know the name. */
    public function languageOf(string $name): ?string
    {
        return $this->entries[$name]['language'] ?? null;
    }

    /** Lets the platform prepare the class of a registered name, once. */
    public function prepare(string $name): void
    {
        if ($this->prepare === null || !isset($this->entries[$name]) || isset($this->prepared[$name])) {
            return;
        }
        $this->prepared[$name] = true;
        ($this->prepare)($name);
    }

    /**
     * The options the platform keeps for the class of a stored name, by name; [] without them.
     * Asked once per name. Any stored name, registered or not: a plugin of another vendor has
     * options too.
     *
     * @return array<string, mixed>
     */
    public function optionsOf(string $name): array
    {
        if ($this->options === null) {
            return [];
        }

        return $this->optionsOf[$name] ??= (array) ($this->options)($name);
    }

    /**
     * The classes a new method of a kind may take, in their order: what the callable of the
     * platform answers for the folder, else the classes of the entries of the kind.
     *
     * @param string $folder the folder of the plugins of the kind: eventgallery_pay, eventgallery_ship, eventgallery_sur
     *
     * @return string[]
     */
    public function providersOf(string $folder): array
    {
        if ($this->providers !== null) {
            return array_values(array_map('strval', ($this->providers)($folder)));
        }

        $classes = [];
        foreach ($this->entries as $entry) {
            if ($entry['kind'] !== '' && 'eventgallery_' . $entry['kind'] === $folder && !in_array($entry['class'], $classes, true)) {
                $classes[] = $entry['class'];
            }
        }

        return $classes;
    }

    /**
     * The name of a provider as the lists and the form of a method name it: the name of its
     * working class without the kind the screen already says ("Payment: PayPal Checkout" becomes
     * "PayPal Checkout").
     *
     * @param string $class a working class which exists
     */
    public static function providerName(string $class): string
    {
        return (string) preg_replace('/^(Payment|Shipping|Surcharge):\s*/', '', (string) $class::getClassName());
    }
}
