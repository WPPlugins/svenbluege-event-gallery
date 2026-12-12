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
 * One tier of the scale prices of a format, as a buyer reads it.
 *
 * For a format whose price per item drops (the type "discount") a tier is a range of
 * quantities with one price per item: "1-9: 2.00", "from 10: 1.80". The first range is the
 * price of the format up to the first scale price. For a format with packages a tier is one
 * package: from is its size, the price the price of one item in it, getPackagePrice() what
 * the whole package costs.
 */
final class ScaleTier
{
    private int $from;

    private ?int $to;

    private Money $price;

    private int $savingPercent;

    private bool $active;

    private bool $base;

    public function __construct(int $from, ?int $to, Money $price, int $savingPercent, bool $active, bool $base = false)
    {
        $this->from = $from;
        $this->to = $to;
        $this->price = $price;
        $this->savingPercent = $savingPercent;
        $this->active = $active;
        $this->base = $base;
    }

    /**
     * The first quantity of the tier; the size of a package.
     */
    public function getFrom(): int
    {
        return $this->from;
    }

    /**
     * The last quantity of the tier, null for the last tier and for a package.
     */
    public function getTo(): ?int
    {
        return $this->to;
    }

    /**
     * The price of one item in this tier.
     */
    public function getPrice(): Money
    {
        return $this->price;
    }

    /**
     * The price of a whole package of this size: the price of one item times the size.
     */
    public function getPackagePrice(): Money
    {
        return new Money($this->price->getAmount() * $this->from, $this->price->getCurrency());
    }

    /**
     * What an item of this tier saves against the price of the format, in whole percent rounded
     * down; 0 when it saves nothing (a tier may cost as much as the format, or more).
     */
    public function getSavingPercent(): int
    {
        return $this->savingPercent;
    }

    /**
     * The tier which applies to the quantity; for packages every package the quantity uses.
     */
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * The range of the price of the format below the first scale price.
     */
    public function isBase(): bool
    {
        return $this->base;
    }
}
