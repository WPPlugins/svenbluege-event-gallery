<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Pricing\ScalePriceState;
use Svenbluege\Component\Eventgallery\Site\Library\Pricing\ScaleTier;

defined('ABSPATH') || exit;

/**
 * The words of the scale prices, one place for the snippets of the format dialog and the cart
 * (imageset/scaleprice/*, cart/lineitem): the range of a tier, the name of a package, the
 * saving, how many items count, how a quantity is packed, the sentence on the way to the next
 * tier and the short sentence the live region says. The method named ...Html returns escaped
 * HTML for a string, the others plain text which the snippet prints through its contexts.
 *
 * The texts which name a number of items have a key for one (`_1`), and the two which print a
 * number in bold take it as {missing} or {count} instead of %d, so the language string stays
 * without markup and a language override can move the number.
 */
final class ScalePriceWords
{
    /**
     * The range of a tier: "1–9", "10" for a range of one quantity, "from 50" for the last; the
     * name of a package for a package ("25-pack").
     */
    public static function range(ScaleTier $tier, bool $package = false): string
    {
        if ($package) {
            return self::packName($tier->getFrom());
        }
        if ($tier->getTo() === null) {
            return self::t('COM_EVENTGALLERY_SCALEPRICE_FROM', $tier->getFrom());
        }
        if ($tier->getTo() === $tier->getFrom()) {
            return (string) $tier->getFrom();
        }

        return $tier->getFrom() . "\u{2013}" . $tier->getTo();
    }

    /**
     * The name of a package of a size: "25-pack", "25er-Paket".
     */
    public static function packName(int $size): string
    {
        return self::t('COM_EVENTGALLERY_SCALEPRICE_PACK', $size);
    }

    /**
     * The saving of a tier, "−10%"; empty when it saves nothing.
     */
    public static function saving(ScaleTier $tier): string
    {
        return $tier->getSavingPercent() > 0 ? self::t('COM_EVENTGALLERY_SCALEPRICE_SAVING', $tier->getSavingPercent()) : '';
    }

    /**
     * A price per item: "1.80 EUR per item".
     */
    public static function perItem($price): string
    {
        return self::t('COM_EVENTGALLERY_SCALEPRICE_PRICE_PER_ITEM', (string) $price);
    }

    /**
     * How many items count: "12 in your cart" for a format whose items count together, "7 of
     * this image in your cart" for one whose row counts.
     */
    public static function count(ScalePriceState $state): string
    {
        $key = $state->countsWholeFormat() ? 'COM_EVENTGALLERY_SCALEPRICE_IN_CART' : 'COM_EVENTGALLERY_SCALEPRICE_IN_CART_IMAGE';

        return self::plural($key, $state->getQuantity());
    }

    /**
     * How the items are packed, the free ones at the end: "1 × 25-pack + 5 single items + 2 free";
     * empty for a price per item or a quantity of none.
     */
    public static function split(ScalePriceState $state): string
    {
        $split = $state->getSplit();
        if ($split === null || $state->getQuantity() === 0) {
            return '';
        }

        $parts = [];
        foreach ($split->getPackages() as $package) {
            $parts[] = $package['count'] . "\u{00A0}\u{00D7} " . self::packName($package['size']);
        }
        if ($split->getSingles() > 0) {
            $parts[] = self::plural('COM_EVENTGALLERY_SCALEPRICE_SINGLES', $split->getSingles());
        }
        if ($state->getFreeQuantity() > 0) {
            $parts[] = self::plural('COM_EVENTGALLERY_SCALEPRICE_FREE', $state->getFreeQuantity());
        }

        return implode(' + ', $parts);
    }

    /**
     * Where the quantity stands, as the words the snippet imageset/scaleprice/progress prints
     * through its contexts; null while the cart has none of it.
     *
     * - `count`: "12 in your cart ·" for a price per item, "30 in your cart:" for packages;
     * - a price per item: `pieces`, the sentence "{missing} more to 1.49 EUR per item" cut at
     *   the number, which the snippet prints in bold between the pieces (`missing`), or the one
     *   piece "the best price is reached" (`missing` is null);
     * - packages: `split` ("1 × 25-pack + 5 single items"), `total` and `saving` ("−7.50 EUR",
     *   empty for none).
     *
     * @return array{count: string, package: bool, pieces: string[], missing: ?int, split: string, total: string, saving: string}|null
     */
    public static function status(ScalePriceState $state): ?array
    {
        if ($state->getQuantity() === 0) {
            return null;
        }

        if ($state->isPackage()) {
            return [
                'count' => self::count($state) . ':',
                'package' => true,
                'pieces' => [],
                'missing' => null,
                'split' => self::split($state),
                'total' => (string) $state->getTotal(),
                'saving' => $state->getSaving()->getAmount() > 0 ? "\u{2212}" . $state->getSaving() : '',
            ];
        }

        $next = $state->getNextTier();
        if ($next === null) {
            $pieces = [self::t('COM_EVENTGALLERY_SCALEPRICE_BEST_PRICE')];
            $missing = null;
        } else {
            $missing = $state->getMissingQuantity();
            $pieces = explode('{missing}', str_replace('{price}', (string) $next->getPrice(), self::plural('COM_EVENTGALLERY_SCALEPRICE_NEXT_TIER', $missing)));
        }

        return [
            'count' => self::count($state) . " \u{00B7}",
            'package' => false,
            'pieces' => $pieces,
            'missing' => $missing,
            'split' => '',
            'total' => '',
            'saving' => '',
        ];
    }

    /**
     * The same words as escaped HTML, for code which needs a string (an override from before
     * the snippet printed the markup itself); empty while the cart has none of it. The count
     * stands in a span of its own (eg-scale__count, muted), the total in bold, the saving in
     * eg-scale__saving.
     */
    public static function statusHtml(ScalePriceState $state): string
    {
        $status = self::status($state);
        if ($status === null) {
            return '';
        }

        if ($status['package']) {
            $html = self::esc($status['split']) . ' = <strong class="eg-scale__total">' . self::esc($status['total']) . '</strong>';
            if ($status['saving'] !== '') {
                $html .= ' <span class="eg-scale__saving">(' . self::esc($status['saving']) . ')</span>';
            }
        } else {
            $html = implode('<strong>' . $status['missing'] . '</strong>', array_map([self::class, 'esc'], $status['pieces']));
        }

        return '<span class="eg-scale__count">' . self::esc($status['count']) . '</span> ' . $html;
    }

    /**
     * The chip of a row of the cart which says which scale price lowered its price: "Tier from
     * 10", "in the 25-pack" (the largest package used); empty when the price per item is the
     * price of the format or higher.
     */
    public static function chip(ScalePriceState $state): string
    {
        $active = $state->getActiveTier();
        if ($active === null || $active->isBase() || !$state->isBelowBasePrice()) {
            return '';
        }

        return $state->isPackage()
            ? self::t('COM_EVENTGALLERY_SCALEPRICE_CHIP_PACK', self::packName($active->getFrom()))
            : self::t('COM_EVENTGALLERY_SCALEPRICE_CHIP_TIER', $active->getFrom());
    }

    /**
     * The short sentence a screen reader hears when the tier changes: "Now 1.49 EUR per item",
     * "Now 1 × 25-pack + 5 single items = 22.50 EUR".
     */
    public static function announcement(ScalePriceState $state): string
    {
        if ($state->isPackage()) {
            $split = self::split($state);

            return $split === '' ? '' : self::t('COM_EVENTGALLERY_SCALEPRICE_ANNOUNCE', $split . ' = ' . $state->getTotal());
        }

        return self::t('COM_EVENTGALLERY_SCALEPRICE_ANNOUNCE', self::perItem($state->getUnitPrice()));
    }

    private static function t(string $key, mixed ...$args): string
    {
        return Container::translator()->t($key, ...$args);
    }

    private static function plural(string $key, int $count): string
    {
        return Container::translator()->plural($key, $count, $count);
    }

    private static function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
