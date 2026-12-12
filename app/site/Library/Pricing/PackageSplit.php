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

defined('ABSPATH') || exit;

/**
 * How a quantity of a format with package prices is packed: which packages, how many of
 * each, the items outside every package and what all of it costs together.
 *
 * ImageType::getPackageSplit() and getSinglePackageSplit() make it while they add the price
 * up; getPackagePrice() and getSinglePackagePrice() hand out its total. So the sentence a
 * buyer reads ("1 x 25-pack + 5 single items = 22.50") and the price of the cart come out of
 * the same calculation.
 */
final class PackageSplit
{
    /**
     * @var array<int, array{size: int, count: int, price: Money}> the packages, the largest
     *      first; price is the price of one item in that package
     */
    private array $packages;

    private int $singles;

    private Money $singlePrice;

    private Money $total;

    /**
     * @param array<int, array{size: int, count: int, price: Money}> $packages
     */
    public function __construct(array $packages, int $singles, Money $singlePrice, Money $total)
    {
        $this->packages = array_values($packages);
        $this->singles = $singles;
        $this->singlePrice = $singlePrice;
        $this->total = $total;
    }

    /**
     * @return array<int, array{size: int, count: int, price: Money}> the packages, the largest first
     */
    public function getPackages(): array
    {
        return $this->packages;
    }

    /**
     * The number of packages of a size; 0 when the split has none of it.
     */
    public function getPackageCount(int $size): int
    {
        foreach ($this->packages as $package) {
            if ($package['size'] === $size) {
                return $package['count'];
            }
        }

        return 0;
    }

    /**
     * The largest package of the split, or null when every item is a single one.
     *
     * @return array{size: int, count: int, price: Money}|null
     */
    public function getLargestPackage(): ?array
    {
        return $this->packages[0] ?? null;
    }

    /**
     * The items outside every package.
     */
    public function getSingles(): int
    {
        return $this->singles;
    }

    /**
     * What one item outside the packages costs.
     */
    public function getSinglePrice(): Money
    {
        return $this->singlePrice;
    }

    /**
     * The items of the split: the packages and the singles.
     */
    public function getQuantity(): int
    {
        $quantity = $this->singles;
        foreach ($this->packages as $package) {
            $quantity += $package['size'] * $package['count'];
        }

        return $quantity;
    }

    /**
     * The price of the whole quantity.
     */
    public function getTotal(): Money
    {
        return $this->total;
    }
}
