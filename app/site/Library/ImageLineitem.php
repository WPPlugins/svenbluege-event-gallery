<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Money;
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;

defined('ABSPATH') || exit;


class ImageLineitem extends Lineitem
{

    /**
     * @var File
     */
    protected $_file = null;
    /**
     * @var ImageType
     */
    protected $_imagetype = null;

    /**
     * @var string
     */
    protected $_lineitem_table = 'Imagelineitem';

    protected $_ls_caption = NULL;

    protected $_ls_title = NULL;

    /**
     * creates the lineitem object. The given $lineitem can be an \stdClass object or a id of a line item.
     * This is necessary since a lineitemcontainer can already preload it's line items with a single query.
     *
     * @param $lineitem
     */
    function __construct($lineitem)
    {
        parent::__construct($lineitem);

        $this->_ls_title = new Localizablestring($this->_lineitem->original_filetitle);
        $this->_ls_caption = new Localizablestring($this->_lineitem->original_filecaption);
    }


    /**
     * @return string
     */
    public function getMiniCartThumb()
    {
        return $this->getFile()->getMiniCartThumb($this);
    }

    /**
 * @return string
 */
    public function getCartThumb()
    {
        if ($this->getFile() != null) {
            return $this->getFile()->getCartThumb($this);
        }

        return "";
    }

    /**
     * @return string
     */
    public function getOrderThumb()
    {
        if ($this->getFile() != null) {
            return $this->getFile()->getOrderThumb($this);
        }

        return "";
    }

    /**
     * @return string
     */
    public function getMailThumbUrl()
    {
        if ($this->getFile() != null) {
            return $this->getFile()->getMailThumbUrl($this);
        }

        return "";
    }

    /**
     * @return \Svenbluege\Component\Eventgallery\Site\Library\File\File
     */
    public function getFile()
    {
        if ($this->_file == null) {
            /**
             * @var FileFactory $fileFactory
             */
            $fileFactory = FileFactory::getInstance();
            try {
                $this->_file = $fileFactory->getFile($this->_lineitem->folder, $this->_lineitem->file);
            } catch (\InvalidArgumentException $e) {

            }
        }
        return $this->_file;
    }

    /**
     * @return string
     */
    public function getFileName()
    {
        return $this->_lineitem->file;
    }

    /**
     * @return string
     */
    public function getFolderName()
    {
        return $this->_lineitem->folder;
    }

    /**
     * @return ImageType|null
     */
    public function getImageType()
    {
        /**
         * @var ImageTypeFactory $imagetypeMgr
         */
        $imagetypeMgr = ImageTypeFactory::getInstance();

        if ($this->_imagetype == null) {
            $this->_imagetype = $imagetypeMgr->getImagetypeById($this->_lineitem->imagetypeid);
        }

        return $this->_imagetype;
    }

    /**
     * @return string
     */
    public function getBuyerNote()
    {
        return $this->_lineitem->buyernote;
    }

    /**
     * @param string $note
     */
    public function setBuyerNote($note)
    {
        $this->_lineitem->buyernote = $note;
        $this->_store();
    }

    /**
     * @return string
     */
    public function getSellerNote()
    {
        return $this->_lineitem->sellernote;
    }

    /**
     * Changes the format of the line item (the format select and the form of the cart page).
     * Only a format the file may be ordered in is taken (ImageTypeSet::getOrderableImageType()).
     * Any other id - a format unpublished while the cart page was open, one outside the set,
     * one for the other media type - is not taken: the line item keeps its format while that
     * one can still be ordered, else it gets the fallback format of the set for the type of
     * the file. A buyer never gets an error for it; the caller shows a notice on false.
     *
     * @param int|string $imagetypeid
     *
     * @return bool true when the line item has the format it was asked for
     */
    public function setImageType($imagetypeid): bool
    {
        $file = $this->getFile();
        $set = $file->getImageTypeSet();
        $asked = $set->getOrderableImageType($imagetypeid, $file->getType());
        if ($asked == null && $set->getOrderableImageType($this->_lineitem->imagetypeid, $file->getType()) != null) {
            return false;
        }

        /* @var $newImageType ImageType */
        $newImageType = $asked ?? $set->getFallbackImageType($file->getType());
        if ($newImageType != null) {
            $this->_lineitem->imagetypeid = $newImageType->getId();
            $this->_lineitem->singleprice = $newImageType->getPrice()->getAmount();
            $this->_lineitem->currency = $newImageType->getPrice()->getCurrency();
            $this->_store();
            $this->_imagetype = null;
        }

        return $asked != null;
    }

    public function getOriginalFilename() {
        return $this->_lineitem->original_filename;
    }

    /**
     * Returns the title of the image
     *
     * @param string $languageTag
     * @return string
     */
    public function getFileTitle($languageTag = null) {
        if (null == $this->_ls_title) {
            return "";
        }
        return $this->_ls_title->get($languageTag);
    }

    /**
     * Returns the title of the image
     *
     * @param string $languageTag
     * @return string
     */
    public function getFileCaption($languageTag = null) {
        if ($this->_ls_caption == null) {
            return "";
        }
        return $this->_ls_caption->get($languageTag);
    }

    /**
     * Return true if the price of that item is included in the price of another line item.
     *
     * @return bool
     */
    public function isPriceIncluded() {
        return $this->_lineitem->priceincluded == 1;
    }

    /**
     * The price one item of this line cost, when every item cost the same: the price of the line
     * divided by its quantity, if that is an amount of whole cents and a price the item can
     * have - the single price stored with the line, the price of its format or one of its scale
     * prices. Null for a line of a format with packages per format (its first line carries the
     * price of every item of the format, the others are included), and for a line whose items
     * cost different amounts: packages and single items, free and paid items, a capped price.
     *
     * The review, the confirmation, the order pages and the order mails print it as the price per
     * item. Until 7.0.0 they printed the single price stored with the line, which is the price of
     * the format without the scale prices, beside a total which the scale prices had lowered.
     *
     * @return Money|null
     */
    public function getPricePerItem()
    {
        $quantity = (int) $this->getQuantity();
        if ($this->isPriceIncluded() || $quantity <= 0) {
            return null;
        }

        // packages per format: the first row carries the price of all items of the format
        $imageType = $this->getImageType();
        if ($imageType != null && count($imageType->getScalePrices()) > 0
            && $imageType->getScalePriceScope() == ImageType::SCALEPRICE_SCOPE_IMAGETYPE
            && $imageType->getScalePriceType() != ImageType::SCALEPRICE_TYPE_DISCOUNT) {
            return null;
        }

        $total = $this->getPrice()->getAmount();
        $amount = round($total / $quantity, 2);
        if (abs($amount * $quantity - $total) >= 0.005) {
            return null;
        }

        $prices = [$this->getSinglePrice()->getAmount()];
        if ($imageType != null) {
            $prices[] = $imageType->getBasePrice()->getAmount();
            foreach ($imageType->getScalePrices() as $scalePrice) {
                $prices[] = $scalePrice->getPrice()->getAmount();
            }
        }

        foreach ($prices as $price) {
            if (abs($price - $amount) < 0.005) {
                return new Money($amount, $this->_lineitem->currency);
            }
        }

        return null;
    }

    /**
     * @param $isIncluded bool
     */
    public function setPriceIncluded($isIncluded) {
        if ($this->isPriceIncluded() == (bool) $isIncluded) {
            return;
        }
        $isIncluded?$this->_lineitem->priceincluded=1:$this->_lineitem->priceincluded=0;
        $this->_store();
    }
}
