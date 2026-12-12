<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Pricing;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Money;
use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;
use Svenbluege\Component\Eventgallery\Site\Library\ImageType;
use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;
use Svenbluege\Component\Eventgallery\Site\Library\ScalePrice;

defined('ABSPATH') || exit;

/**
 * Where a format with scale prices stands for a quantity: the one place the format dialog
 * and the cart take the scale prices from (concepts/image-selling.md, "Scale prices").
 *
 * It knows the tiers with their range, their price per item and what they save against the
 * price of the format, the tier which applies, the quantity which counts, how many items are
 * missing to the next tier, how a quantity of a format with packages is packed, the free
 * items, and the scale discount of a whole cart. It calculates no price of its own: the
 * prices come from ImageType::getPrice(), getPackageSplit() and getSinglePackageSplit(), the
 * functions CartManager calculates the cart with, and the quantities follow CartManager:
 *
 * - discount, per format: the price per item of the tier of all items of the format in the
 *   cart, the free items included; the free items cost nothing.
 * - discount, per row: the price per item of the tier of the items of the row without the
 *   free ones.
 * - package and single package: the packages of the items without the free ones, of the
 *   format (per format) or of the row (per row).
 *
 * A row is all rows of one image in the format: two rows of the same image and format (Add
 * another format, a format changed in the cart) count as one, with one free quantity
 * (rowsOfTheImage()).
 *
 * A scale type or scope CartManager does not know is calculated as packages per row there,
 * and so it is here.
 */
final class ScalePriceState
{
    private ImageType $imageType;

    private string $type;

    private string $scope;

    private int $quantity;

    /** @var ScaleTier[] */
    private array $tiers = [];

    private ?PackageSplit $split = null;

    private function __construct(ImageType $imageType, int $quantity)
    {
        $this->imageType = $imageType;
        [$this->type, $this->scope] = self::kindOf($imageType);
        $this->quantity = max(0, $quantity);

        if ($this->isPackage() && $this->hasScalePrices()) {
            $this->split = $this->type === ImageType::SCALEPRICE_TYPE_SINGLEPACKAGE
                ? $imageType->getSinglePackageSplit($this->getChargedQuantity())
                : $imageType->getPackageSplit($this->getChargedQuantity());
        }

        $this->tiers = $this->isPackage() ? $this->packageTiers() : $this->discountTiers();
    }

    /**
     * The state for a number of items: of the format (per format) or of one row (per row).
     */
    public static function forQuantity(ImageType $imageType, int $quantity): self
    {
        return new self($imageType, $quantity);
    }

    /**
     * The state of a format in a cart: every item of the format for the scope "per format",
     * the rows of the image for "per row" - none without an image (the dialog for several
     * images), without a cart, or when the image is not in the cart in this format.
     */
    public static function inCart(ImageType $imageType, ?LineitemContainer $cart, ?string $folder = null, ?string $file = null): self
    {
        if ($cart === null) {
            // a visitor without a cart: nothing of the format is in it
            return new self($imageType, 0);
        }

        if (self::countsTheFormat($imageType)) {
            return new self($imageType, self::itemsOfTheFormat($imageType, $cart));
        }

        return new self($imageType, $folder !== null && $file !== null ? self::itemsOfTheImage($imageType, $cart, $folder, $file) : 0);
    }

    /**
     * The state a row of the cart stands in: the format (per format) or the rows of its image
     * (per row).
     */
    public static function forLineitem(ImageLineitem $lineitem, LineitemContainer $cart): self
    {
        $imageType = $lineitem->getImageType();

        return new self($imageType, self::countsTheFormat($imageType)
            ? self::itemsOfTheFormat($imageType, $cart)
            : self::itemsOfTheImage($imageType, $cart, $lineitem->getFolderName(), $lineitem->getFileName()));
    }

    /**
     * The scale discount of a cart: for every format with scale prices what its items would
     * cost at the price of the format, minus what its rows cost. The free items are not part of
     * it - they are free whatever the scale prices say - and a format whose tiers cost more
     * than its price adds nothing.
     */
    public static function cartDiscount(LineitemContainer $cart): Money
    {
        $amount = 0.0;

        foreach ($cart->getUsedImageTypes() ?? [] as $imageType) {
            /** @var ImageType $imageType */
            if (count($imageType->getScalePrices()) == 0) {
                continue;
            }

            $free = max(0, (int) $imageType->getFreeQuantity());
            $charged = 0;
            $paid = 0.0;
            $itemsPerImage = [];

            foreach ($cart->getLineItemsByImageType($imageType) as $lineitem) {
                /** @var ImageLineitem $lineitem */
                $paid += $lineitem->getPrice()->getAmount();
                $image = $lineitem->getFolderName() . '/' . $lineitem->getFileName();
                $itemsPerImage[$image] = ($itemsPerImage[$image] ?? 0) + (int) $lineitem->getQuantity();
            }
            if (self::countsTheFormat($imageType)) {
                $charged = max(array_sum($itemsPerImage) - $free, 0);
            } else {
                foreach ($itemsPerImage as $items) {
                    $charged += max($items - $free, 0);
                }
            }

            $discount = $imageType->getBasePrice()->getAmount() * $charged - $paid;
            if ($discount > 0.005) {
                $amount += $discount;
            }
        }

        return new Money(round($amount, 2), '');
    }

    public function getImageType(): ImageType
    {
        return $this->imageType;
    }

    /**
     * discount, package or singlepackage (ImageType::SCALEPRICE_TYPE_*), as CartManager
     * calculates it.
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * imagetype or lineitem (ImageType::SCALEPRICE_SCOPE_*), as CartManager calculates it.
     */
    public function getScope(): string
    {
        return $this->scope;
    }

    public function hasScalePrices(): bool
    {
        return count($this->imageType->getScalePrices()) > 0;
    }

    /**
     * True for packages and the single package, false for a price per item which drops.
     */
    public function isPackage(): bool
    {
        return $this->type !== ImageType::SCALEPRICE_TYPE_DISCOUNT;
    }

    /**
     * True when all items of the format in the cart count, false when only the row counts.
     */
    public function countsWholeFormat(): bool
    {
        return $this->scope === ImageType::SCALEPRICE_SCOPE_IMAGETYPE;
    }

    /**
     * The items in the cart which count: of the format, or of the row.
     */
    public function getQuantity(): int
    {
        return $this->quantity;
    }

    /**
     * The items of the quantity which are free (the free quantity of the format).
     */
    public function getFreeQuantity(): int
    {
        return min(max(0, (int) $this->imageType->getFreeQuantity()), $this->quantity);
    }

    /**
     * The items which are paid for: the quantity without the free ones.
     */
    public function getChargedQuantity(): int
    {
        return $this->quantity - $this->getFreeQuantity();
    }

    /**
     * The number the tier or the packages are chosen by: for a price per item which drops per
     * format the whole quantity (the free items count for the tier), otherwise the items which
     * are paid for.
     */
    public function getTierQuantity(): int
    {
        if (!$this->isPackage() && $this->countsWholeFormat()) {
            return $this->quantity;
        }

        return $this->getChargedQuantity();
    }

    /**
     * The price of one item of the format without any scale price.
     */
    public function getBasePrice(): Money
    {
        return $this->imageType->getBasePrice();
    }

    /**
     * The tiers: the ranges of a price per item which drops, or the packages.
     *
     * @return ScaleTier[]
     */
    public function getTiers(): array
    {
        return $this->tiers;
    }

    /**
     * The tier which applies: for a price per item the tier of the tier quantity (of one item
     * while there is none), for packages the largest package the quantity uses - null while it
     * uses none.
     */
    public function getActiveTier(): ?ScaleTier
    {
        $active = null;
        foreach ($this->tiers as $tier) {
            if ($tier->isActive() && ($active === null || $tier->getFrom() > $active->getFrom())) {
                $active = $tier;
            }
        }

        return $active;
    }

    /**
     * The next tier worth reaching: for a price per item the first tier after the active one
     * whose price is lower, for packages the smallest package larger than the tier quantity.
     * Null at the best price.
     */
    public function getNextTier(): ?ScaleTier
    {
        $tierQuantity = $this->getTierQuantity();

        if ($this->isPackage()) {
            foreach ($this->tiers as $tier) {
                if ($tier->getFrom() > $tierQuantity) {
                    return $tier;
                }
            }

            return null;
        }

        $active = $this->getActiveTier();
        $passed = false;
        foreach ($this->tiers as $tier) {
            if ($passed && $active !== null && $tier->getPrice()->getAmount() < $active->getPrice()->getAmount() - 0.00001) {
                return $tier;
            }
            if ($tier === $active) {
                $passed = true;
            }
        }

        return null;
    }

    /**
     * How many items are missing to the next tier; 0 at the best price.
     */
    public function getMissingQuantity(): int
    {
        $next = $this->getNextTier();

        return $next === null ? 0 : max(0, $next->getFrom() - $this->getTierQuantity());
    }

    /**
     * How far the quantity is on the way from the tier it is in to the next one, 0 to 1; 1 at
     * the best price. The way of the first range starts at 0 items.
     */
    public function getProgress(): float
    {
        $next = $this->getNextTier();
        if ($next === null) {
            return 1.0;
        }

        $start = 0;
        $tierQuantity = $this->getTierQuantity();
        foreach ($this->tiers as $tier) {
            if (!$tier->isBase() && $tier->getFrom() <= $tierQuantity && $tier->getFrom() < $next->getFrom()) {
                $start = $tier->getFrom();
            }
        }

        $way = $next->getFrom() - $start;

        return $way > 0 ? min(1.0, max(0.0, ($tierQuantity - $start) / $way)) : 0.0;
    }

    /**
     * The price of one item now: for a price per item the price of the tier which applies (of
     * one item while the cart has none), for packages the price of an item in the largest
     * package used, or of a single item.
     */
    public function getUnitPrice(): Money
    {
        if ($this->isPackage()) {
            $largest = $this->split !== null ? $this->split->getLargestPackage() : null;
            if ($largest !== null) {
                return $largest['price'];
            }

            return $this->getSinglePrice();
        }

        return $this->imageType->getPrice(max($this->getTierQuantity(), 1));
    }

    /**
     * The price of an item outside the packages: of every further item for the single package,
     * the price of the format for packages, the price of one item for a price per item.
     */
    public function getSinglePrice(): Money
    {
        if ($this->type === ImageType::SCALEPRICE_TYPE_SINGLEPACKAGE) {
            return $this->imageType->getPrice(1);
        }
        if ($this->isPackage()) {
            return $this->split !== null ? $this->split->getSinglePrice() : $this->getBasePrice();
        }

        return $this->imageType->getPrice(1);
    }

    /**
     * How the items which are paid for are packed; null for a price per item.
     */
    public function getSplit(): ?PackageSplit
    {
        return $this->split;
    }

    /**
     * What the items which are paid for cost.
     */
    public function getTotal(): Money
    {
        if ($this->split !== null) {
            return $this->split->getTotal();
        }

        if ($this->isPackage()) {
            return new Money($this->getBasePrice()->getAmount() * $this->getChargedQuantity(), '');
        }

        return new Money($this->getUnitPrice()->getAmount() * $this->getChargedQuantity(), '');
    }

    /**
     * What the items which are paid for save against the price of the format; never below 0.
     */
    public function getSaving(): Money
    {
        $saving = $this->getBasePrice()->getAmount() * $this->getChargedQuantity() - $this->getTotal()->getAmount();

        return new Money($saving > 0.005 ? round($saving, 2) : 0, '');
    }

    /**
     * True when the price per item now is lower than the price of the format.
     */
    public function isBelowBasePrice(): bool
    {
        return $this->getUnitPrice()->getAmount() < $this->getBasePrice()->getAmount() - 0.00001;
    }

    /**
     * The scale prices of a price per item: the price of the format up to the first scale price
     * (when that starts above one item), then one tier per scale price up to the next.
     *
     * @return ScaleTier[]
     */
    private function discountTiers(): array
    {
        $scalePrices = $this->usableScalePrices(1);
        if (count($scalePrices) === 0) {
            return [];
        }

        $base = $this->getBasePrice();
        $current = max($this->getTierQuantity(), 1);
        $ranges = [];

        $first = (int) $scalePrices[0]->getQuantity();
        if ($first > 1) {
            $ranges[] = [1, $first - 1, $base, true];
        }
        for ($i = 0; $i < count($scalePrices); $i++) {
            $to = isset($scalePrices[$i + 1]) ? (int) $scalePrices[$i + 1]->getQuantity() - 1 : null;
            $ranges[] = [(int) $scalePrices[$i]->getQuantity(), $to, $scalePrices[$i]->getPrice(), false];
        }

        $tiers = [];
        foreach ($ranges as [$from, $to, $price, $isBase]) {
            $active = $from <= $current && ($to === null || $current <= $to);
            $tiers[] = new ScaleTier($from, $to, $price, $this->savingPercent($price), $active, $isBase);
        }

        return $tiers;
    }

    /**
     * The packages: one tier per scale price of more than one item, the smallest first,
     * active when the packed quantity uses it.
     *
     * @return ScaleTier[]
     */
    private function packageTiers(): array
    {
        $tiers = [];
        foreach ($this->usableScalePrices(2) as $scalePrice) {
            $size = (int) $scalePrice->getQuantity();
            $active = $this->split !== null && $this->split->getPackageCount($size) > 0;
            $tiers[] = new ScaleTier($size, null, $scalePrice->getPrice(), $this->savingPercent($scalePrice->getPrice()), $active);
        }

        return $tiers;
    }

    /**
     * The scale prices from a quantity on, sorted, one per quantity: of two with the same
     * quantity the later one, which is the one getPrice() applies.
     *
     * @return ScalePrice[]
     */
    private function usableScalePrices(int $minimum): array
    {
        $byQuantity = [];
        foreach ($this->imageType->getScalePrices() as $scalePrice) {
            /** @var ScalePrice $scalePrice */
            if ((int) $scalePrice->getQuantity() >= $minimum) {
                $byQuantity[(int) $scalePrice->getQuantity()] = $scalePrice;
            }
        }
        ksort($byQuantity);

        return array_values($byQuantity);
    }

    /**
     * The saving in whole percent, rounded down: a buyer never reads more than the real saving
     * (2.00 to 1.49 is 25.5 %, shown as 25 %). The tiny addition keeps 10 % from becoming 9 %
     * through the binary fractions of the amounts.
     */
    private function savingPercent(Money $price): int
    {
        $base = $this->getBasePrice()->getAmount();
        if ($base <= 0) {
            return 0;
        }

        return max(0, (int) floor(($base - $price->getAmount()) / $base * 100 + 0.000001));
    }

    /**
     * The type and the scope CartManager::_calculateSubTotal() calculates a format with: the six
     * combinations of a type and a scope, packages per row for everything else.
     *
     * @return array{0: string, 1: string}
     */
    public static function kindOf(ImageType $imageType): array
    {
        $type = (string) $imageType->getScalePriceType();
        $scope = (string) $imageType->getScalePriceScope();
        $types = [ImageType::SCALEPRICE_TYPE_DISCOUNT, ImageType::SCALEPRICE_TYPE_PACKAGE, ImageType::SCALEPRICE_TYPE_SINGLEPACKAGE];
        $scopes = [ImageType::SCALEPRICE_SCOPE_IMAGETYPE, ImageType::SCALEPRICE_SCOPE_LINEITEM];

        if (in_array($type, $types, true) && in_array($scope, $scopes, true)) {
            return [$type, $scope];
        }

        return [ImageType::SCALEPRICE_TYPE_PACKAGE, ImageType::SCALEPRICE_SCOPE_LINEITEM];
    }

    private static function countsTheFormat(ImageType $imageType): bool
    {
        return self::kindOf($imageType)[1] === ImageType::SCALEPRICE_SCOPE_IMAGETYPE;
    }

    private static function itemsOfTheFormat(ImageType $imageType, LineitemContainer $cart): int
    {
        $quantity = 0;
        foreach ($cart->getLineItemsByImageType($imageType) as $lineitem) {
            $quantity += (int) $lineitem->getQuantity();
        }

        return $quantity;
    }

    /**
     * The items of one image in the format: the rows of the image count together.
     */
    private static function itemsOfTheImage(ImageType $imageType, LineitemContainer $cart, string $folder, string $file): int
    {
        $quantity = 0;
        foreach ($cart->getLineItemsByImageType($imageType) as $lineitem) {
            /** @var ImageLineitem $lineitem */
            if ($lineitem->getFolderName() === $folder && $lineitem->getFileName() === $file) {
                $quantity += (int) $lineitem->getQuantity();
            }
        }

        return $quantity;
    }
}
