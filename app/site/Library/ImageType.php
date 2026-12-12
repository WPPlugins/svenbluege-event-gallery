<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library;
use Svenbluege\Component\Eventgallery\Administrator\Table\ImagetypeTable;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Money;
use Svenbluege\Component\Eventgallery\Site\Library\Database\DatabaseObject;
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeGroupFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\WatermarkFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Pricing\PackageSplit;

defined('ABSPATH') || exit;

class ImageType extends DatabaseObject
{
    /**
     * @var ImagetypeTable
     */
    protected $_imagetype = NULL;
    protected $_imagetype_id = NULL;
    protected $_ls_displayname = NULL;
    protected $_ls_description = NULL;
    protected $_scaleprice = NULL;

    const SCALEPRICE_SCOPE_LINEITEM = "lineitem";
    const SCALEPRICE_SCOPE_IMAGETYPE = "imagetype";
    const SCALEPRICE_TYPE_PACKAGE = "package";
    const SCALEPRICE_TYPE_SINGLEPACKAGE = "singlepackage";
    const SCALEPRICE_TYPE_DISCOUNT = "discount";

    public function __construct($object)
    {
        if (!is_object($object)) {
            throw new \InvalidArgumentException("Can't initialize Imagetype without a Data Object");
        }

        $this->_imagetype = $object;
        $this->_imagetype_id = $object->id;

        $this->_ls_displayname = new Localizablestring($this->_imagetype->displayname);
        $this->_ls_description = new Localizablestring($this->_imagetype->description);

        $scaleprices = null;
        $this->_scaleprice = array();

        if (!empty($this->_imagetype->scaleprice)) {
            $scaleprices = json_decode($this->_imagetype->scaleprice);
        }

        if (null !== $scaleprices ) {
            foreach($scaleprices as $scaleprice) {
                array_push($this->_scaleprice, new ScalePrice($scaleprice->quantity, new Money($scaleprice->price, $this->_imagetype->currency)));
            }
        }

        //sort the scale prices by quantity
        usort($this->_scaleprice,function($a, $b)
        {
            if ( ($a instanceof ScalePrice) && ($b instanceof ScalePrice)) {
                if ($a->getQuantity() == $b->getQuantity()) {
                    return 0;
                }
                return $a->getQuantity() > $b->getQuantity() ? 1 : -1;
            }
            return 0;
        });

        parent::__construct();
    }

    /**
     * @return string the id of the image type
     */
    public function getId()
    {
        return $this->_imagetype->id;
    }

	/**
	* @return float
	*/
    public function getTaxrate() {
        return $this->_imagetype->taxrate;
    }

    /**
     * Returns the single price for the given quantity
     *
     * @param $quantity
     * @return Money() the price value of the image type
     */
    public function getPrice($quantity = 1)
    {
        $price = new Money($this->_imagetype->price, $this->_imagetype->currency);

        $scalePrices = $this->getScalePrices();

        if (count($scalePrices) == 0) {
            return $price;
        }


        /**
         * @var ScalePrice $scalePrice
         */

        foreach ($scalePrices as $scalePrice) {
            if ($scalePrice->getQuantity()<=$quantity) {
                $price = $scalePrice->getPrice();
            }
        }

        return $price;
    }

    /**
     * The price of one item without any scale price: the price of the format.
     *
     * getPrice() is the price for a quantity and takes a scale price of the quantity 1 into
     * account; this one never does. The savings a buyer reads are counted against it.
     *
     * @return Money
     */
    public function getBasePrice()
    {
        return new Money($this->_imagetype->price, $this->_imagetype->currency);
    }

    /**
     * The price of a quantity packed into packages: the largest package which fits, again and
     * again, the rest one by one at the price of the format.
     *
     * @param $quantity
     * @return Money()
     */
    public function getPackagePrice($quantity) {
        return $this->getPackageSplit($quantity)->getTotal();
    }

    /**
     * How getPackagePrice() packs a quantity, with the price it adds up.
     *
     * The scale prices are the packages: a scale price of 25 items at 0.70 is a package of 25
     * items for 17.50. The largest package which fits is taken as long as one fits; every item
     * left is a single one at the price of the format.
     *
     * @param int $quantity
     * @return PackageSplit
     */
    public function getPackageSplit($quantity): PackageSplit
    {
        $quantity = (int) $quantity;
        $scalePrices = $this->getScalePrices();

        if (count($scalePrices) == 0) {
            return new PackageSplit([], max($quantity, 0), $this->getBasePrice(),
                new Money($this->_imagetype->price * $quantity, $this->_imagetype->currency));
        }

        $packages = [];
        $singles = 0;
        $singlePrice = $this->getBasePrice();
        $priceAmount = 0;

        while ($quantity > 0) {
            $winner = null;
            $winnerQuantity = 1;
            $winnerPrice = $this->_imagetype->price;

            /** @var ScalePrice $scalePrice */
            foreach ($scalePrices as $scalePrice) {
                // a scale price of no item would never use up the quantity
                if ($scalePrice->getQuantity() >= 1 && $scalePrice->getQuantity() <= $quantity) {
                    $winner = $scalePrice;
                    $winnerQuantity = $scalePrice->getQuantity();
                    $winnerPrice = $scalePrice->getPrice()->getAmount() * $winnerQuantity;
                }
            }

            $priceAmount += $winnerPrice;
            $quantity -= $winnerQuantity;

            if ($winnerQuantity > 1) {
                $size = (int) $winnerQuantity;
                if (!isset($packages[$size])) {
                    $packages[$size] = ['size' => $size, 'count' => 0, 'price' => $winner->getPrice()];
                }
                $packages[$size]['count']++;
            } else {
                $singles++;
                if ($winner !== null) {
                    $singlePrice = $winner->getPrice();
                }
            }
        }

        return new PackageSplit($packages, $singles, $singlePrice, new Money($priceAmount, $this->_imagetype->currency));
    }

    /**
     * Applies the largest package once and uses single prices on top
     *
     * The minimum price will be the price of the smallest bundle.
     * @param $quantity
     * @return Money()
     */
    public function getSinglePackagePrice($quantity) {
        return $this->getSinglePackageSplit($quantity)->getTotal();
    }

    /**
     * How getSinglePackagePrice() packs a quantity, with the price it adds up: the largest
     * package which fits, once, and every further item at the price of one item.
     *
     * No item costs nothing. Until 7.0.0 the quantity 0 - the free quantity of the format
     * covers every item - cost the price of one item.
     *
     * @param int $quantity
     * @return PackageSplit
     */
    public function getSinglePackageSplit($quantity): PackageSplit
    {
        $quantity = (int) $quantity;
        $scalePrices = $this->getScalePrices();

        if ($quantity <= 0) {
            return new PackageSplit([], 0, $this->getPrice(1), new Money(0, $this->_imagetype->currency));
        }

        if (count($scalePrices) == 0) {
            return new PackageSplit([], $quantity, $this->getBasePrice(),
                new Money($this->_imagetype->price * $quantity, $this->_imagetype->currency));
        }

        $winner = null;
        $winnerQuantity = 1;
        $winnerPrice = $this->_imagetype->price;

        /** @var ScalePrice $scalePrice */
        foreach ($scalePrices as $scalePrice) {
            // grab the smallest package >1 or the next fitting package size
            if ($scalePrice->getQuantity() >= 1 && $scalePrice->getQuantity() <= $quantity) {
                $winner = $scalePrice;
                $winnerQuantity = $scalePrice->getQuantity();
                $winnerPrice = $scalePrice->getPrice()->getAmount() * $winnerQuantity;
            }
        }

        $priceAmount = 0;
        $priceAmount += $winnerPrice;
        $quantity -= $winnerQuantity;

        $furtherPrice = $this->getPrice(1);
        if ($quantity > 0) {
            $priceAmount += $quantity * $furtherPrice->getAmount();
        }

        $packages = [];
        $singles = $quantity;
        if ($winnerQuantity > 1) {
            $packages[] = ['size' => (int) $winnerQuantity, 'count' => 1, 'price' => $winner->getPrice()];
        } else {
            // no package fits: the first item is a single one as well
            $singles++;
        }

        return new PackageSplit($packages, $singles, $furtherPrice, new Money($priceAmount, $this->_imagetype->currency));
    }

    /**
     * returns an array containing the scale price objects
     *
     * return ScalePrice[]
     */
    public function getScalePrices() {
        return $this->_scaleprice;
    }


    /**
     * returns the type of the scale price
     *
     * @return string
     */
    public function getScalePriceType() {
        return $this->_imagetype->scalepricetype;
    }

    /**
     * returns the scope of the scale price
     *
     * @return string
     */
    public function getScalePriceScope() {
        return $this->_imagetype->scalepricescope;
    }

    /**
     * @return string display name of the image type
     */
    public function getName()
    {
        return $this->_imagetype->name;
    }

    /**
     * @return string display name of the image type
     */
    public function getDisplayName()
    {
        return $this->_ls_displayname->get();
    }

    /**
     * @return string description name of the image type
     */
    public function getDescription()
    {
        return $this->_ls_description->get();
    }

    /**
     * @return string
     */
    public function getNote() {
        return $this->_imagetype->note;
    }

    /**
     * Defines if this image type is a digital one. The oposite is a format which has to be shipped physically.
     *
     * @return bool
     */
    public function isDigital() {
        return $this->_imagetype->isdigital==1;
    }

    /**
     * @return bool
     */
    public function isPublished() {
        return $this->_imagetype->published==1;
    }

    /**
     * Defines if this type supports images
     * @return bool
     */
    public function supportsImage() {
        return (int)($this->_imagetype->supportsimage ?? 1) === 1;
    }

    /**
     * Defines if this type supports videos
     * @return bool
     */
    public function supportsVideo() {
        return (int)($this->_imagetype->supportsvideo ?? 0) === 1;
    }

    /**
     * @return string
     */
    public function getSize() {
        return $this->_imagetype->size;
    }

    /**
     * @return float
     */
    public function getWidth() {
        return $this->_imagetype->width;
    }

    /**
     * @return float
     */
    public function getHeight() {
        return $this->_imagetype->height;
    }

    /**
     * @return float
     */
    public function getDepth() {
        return $this->_imagetype->depth;
    }

    /**
     * @return float
     */
    public function getWeight() {
        return $this->_imagetype->weight;
    }

    /**
     * @return int
     */
    public function getMaxOrderQuantity() {
        return $this->_imagetype->maxorderquantity;
    }

    /**
     * @return Money()
     */
    public function getFlatPrice() {
        return new Money($this->_imagetype->flatprice, $this->_imagetype->currency);
    }

    public function getImageTypeGroup() {
        /**
         * @var ImageTypeGroupFactory $imageTypeGroupFactory
         */
        $imageTypeGroupFactory = ImageTypeGroupFactory::getInstance();
        return $imageTypeGroupFactory->getImagetypegroupById($this->_imagetype->imagetypegroupid);
    }

    /**
     * @return int
     */
    public function getFreeQuantity() {
        return $this->_imagetype->freequantity;
    }

    /**
     * returns the watermark object for this folder
     *
     * @return Watermark|null
     */
    public function getWatermark() {

        /**
         * @var WatermarkFactory $watermarkFactory
         * @var Watermark $watermark
         */
        $watermarkFactory = WatermarkFactory::getInstance();

        $watermark = $watermarkFactory->getWatermarkById($this->_imagetype->watermarkid);

        return $watermark;
    }


}
