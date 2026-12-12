<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Administrator\Library\Method;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Money;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Enum\BasketType;
use Svenbluege\Component\Eventgallery\Site\Library\Enum\SupportsDigital;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ShortNumber;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\AbstractMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\DummyMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\MethodRegistry;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\PaymentMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\ShippingMethod;

defined('ABSPATH') || exit;

/**
 * What a row of the lists of payment methods, shipping methods and surcharges says about its
 * method in words: the provider, the price, the carts it is offered for, whether it asks for an
 * address, the rule of a surcharge, and which method checkout preselects. See
 * documentation_internal/concepts/method-screens.md.
 */
class MethodListData
{
    /** the cart types in the order the list names them */
    const CART_TYPES = [BasketType::TYPE_PHYSICAL, BasketType::TYPE_DIGITAL, BasketType::TYPE_MIXED];

    /**
     * The provider of a method as the list names it: the name of its plugin class without the kind
     * the list already says ("Payment: PayPal Checkout" becomes "PayPal Checkout").
     */
    public static function providerName(AbstractMethod $method): string
    {
        return self::providerNameOfClass(get_class($method));
    }

    /**
     * The provider name of a working class, for the provider field of the form as for the lists
     * (Methods\MethodRegistry::providerName()).
     */
    public static function providerNameOfClass(string $class): string
    {
        return MethodRegistry::providerName($class);
    }

    /**
     * The settings a provider stored (the column data), for "Technical details" of the form: pretty
     * JSON with the value of every key which names a secret, a password, a token or a key as dots.
     * Empty when nothing is stored.
     */
    public static function maskedData(string $json): string
    {
        $data = json_decode($json, true);
        if (!is_array($data) || $data === []) {
            return '';
        }

        array_walk_recursive($data, static function (&$value, $key) {
            if (is_string($key) && preg_match('/secret|password|token|key/i', $key) && (string)$value !== '') {
                $value = '••••••••';
            }
        });

        return (string)json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * A method whose class does not exist or whose plugin is switched off: MethodsModel lists it as
     * a DummyMethod, and checkout cannot offer it.
     */
    public static function isPluginMissing(AbstractMethod $method): bool
    {
        return $method instanceof DummyMethod;
    }

    /**
     * The price in words: "Free", "4.90 €", "5 % of the subtotal" or both joined with a plus, and
     * the VAT they include ("incl. 19 % VAT"; empty when free or without VAT).
     *
     * @return array{price: string, vat: string}
     */
    public static function price(AbstractMethod $method): array
    {
        $price = $method->getPrice();
        $percent = (float)$method->getPercentagedPrice();

        $parts = [];
        if ($price->getAmount() > 0) {
            $parts[] = (string)$price;
        }
        if ($percent > 0) {
            $parts[] = Container::translator()->t('COM_EVENTGALLERY_METHODS_PRICE_PERCENT', self::number($percent));
        }

        if ($parts === []) {
            return ['price' => Container::translator()->t('COM_EVENTGALLERY_METHODS_PRICE_FREE'), 'vat' => ''];
        }

        $taxrate = (float)$method->getTaxrate();

        return [
            'price' => implode(' + ', $parts),
            'vat' => $taxrate > 0 ? Container::translator()->t('COM_EVENTGALLERY_METHODS_PRICE_VAT', self::number($taxrate)) : '',
        ];
    }

    /**
     * The carts a payment or shipping method is offered for, in the order of CART_TYPES: a payment
     * method by "Supports digital items" (PaymentMethod::isEligible()), a shipping method by its
     * cart types. None for a surcharge or a method without its plugin.
     *
     * @return string[] BasketType constants
     */
    public static function cartTypes(AbstractMethod $method): array
    {
        if ($method instanceof PaymentMethod) {
            switch ((int)$method->isDoSupportDigital()) {
                case SupportsDigital::SUPPORTS_DIGITAL_YES:
                    return self::CART_TYPES;
                case SupportsDigital::SUPPORTS_DIGITAL_ONLY:
                    return [BasketType::TYPE_DIGITAL];
                default:
                    return [BasketType::TYPE_PHYSICAL];
            }
        }

        if ($method instanceof ShippingMethod) {
            $supported = (array)$method->getSupportedBasketTypes();
            return array_values(array_filter(self::CART_TYPES, static fn($type) => in_array($type, $supported, true)));
        }

        return [];
    }

    /**
     * The badges of the carts a method is offered for: "All carts", or "Prints", "Downloads",
     * "Prints + downloads" for the carts with only prints, only downloads, or both.
     *
     * @param string[] $cartTypes BasketType constants
     * @return string[]
     */
    public static function cartTypeWords(array $cartTypes): array
    {
        if (count(array_intersect(self::CART_TYPES, $cartTypes)) === count(self::CART_TYPES)) {
            return [Container::translator()->t('COM_EVENTGALLERY_METHODS_FITS_ALL')];
        }

        $words = [];
        foreach (self::CART_TYPES as $type) {
            if (in_array($type, $cartTypes, true)) {
                $words[] = Container::translator()->t('COM_EVENTGALLERY_METHODS_FITS_' . $type);
            }
        }

        return $words;
    }

    /**
     * The rule of a surcharge (the plugin stores it in the data as rules.type, minAmount and
     * maxAmount; SurchargeMethod::isEligible() counts both ends in): "Every order", "Subtotal from
     * 20.00 €", "Up to 5 items", "From 2 to 5 items", ...
     */
    public static function rule(AbstractMethod $method): string
    {
        $data = $method->getData();
        $rules = is_object($data) ? ($data->rules ?? null) : null;
        if (!is_object($rules)) {
            return Container::translator()->t('COM_EVENTGALLERY_SURCHARGES_RULE_ALWAYS');
        }

        $items = ($rules->type ?? 'money') === 'itemcount';
        $min = (float)($rules->minAmount ?? 0);
        $max = (float)($rules->maxAmount ?? 0);
        $prefix = $items ? 'COM_EVENTGALLERY_SURCHARGES_RULE_ITEMS_' : 'COM_EVENTGALLERY_SURCHARGES_RULE_SUBTOTAL_';
        $value = static fn(float $value): string => $items ? self::number($value) : (string)new Money($value, null);

        if ($min > 0 && $max > 0) {
            return Container::translator()->t($prefix . 'BETWEEN', $value($min), $value($max));
        }
        if ($min > 0) {
            return Container::translator()->t($prefix . 'FROM', $value($min));
        }
        if ($max > 0) {
            return Container::translator()->t($prefix . 'UP_TO', $value($max));
        }

        return Container::translator()->t('COM_EVENTGALLERY_SURCHARGES_RULE_ALWAYS');
    }

    /**
     * The method checkout preselects, as MethodFactory::getDefaultMethod() picks it: the published
     * default, else the first published method of the list. A method without its plugin is never
     * offered.
     *
     * @param AbstractMethod[] $methods in the order of the list
     */
    public static function effectiveDefaultId(array $methods): ?int
    {
        $firstPublished = null;
        foreach ($methods as $method) {
            if (self::isPluginMissing($method) || !$method->isPublished()) {
                continue;
            }
            if ($method->isDefault()) {
                return (int)$method->getId();
            }
            if ($firstPublished === null) {
                $firstPublished = (int)$method->getId();
            }
        }

        return $firstPublished;
    }

    /**
     * A percentage, a tax rate or a count without trailing zeros, with the decimal separator of the
     * language ("." while the language has none): 19.00 becomes 19, 2.50 becomes 2.5. The rule is
     * shared code (Helper\ShortNumber), which the format screens ask on every platform.
     */
    public static function number(float $value): string
    {
        return ShortNumber::text($value);
    }
}
