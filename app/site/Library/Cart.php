<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library;
use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Access\Reason;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageLineitemFactory;

defined('ABSPATH') || exit;

/**
 * @property mixed cart
 */
class Cart extends LineitemContainer
{

    /**
     * Constants to mark the status of the cart object
     */
    const STATUS_CURRENT = 0;
    const STATUS_HISTORY = 1;

    /**
     * Upper bound for the number of distinct images one bulk add accepts.
     */
    const MAX_BULK_ADD_ITEMS = 500;

    /**
     * Upper bound for the quantity of one line: the column is an int and the totals are sums of
     * quantity times price, so a quantity from a request must not be unbounded.
     */
    const MAX_QUANTITY = 9999;

    protected $_lineitemstatus = Lineitem::TYPE_ORDER;
    /**
     * @var string
     */
    protected $_lineitemcontainer_table = "Cart";

    public function __construct($object)
    {
        if (!is_object($object)) {
            throw new \InvalidArgumentException("Can't create the cart object without a valid data object.");
        }

        $this->_user_id = $object->userid;
        $this->_lineitemcontainer = $object;

        $this->_loadLineItems();
        $this->_loadServiceLineItems();

        parent::__construct();

        $this->_deleteLineItemsOfDeletedImages();

    }

    /**
     * @param $lineitemid
     *
     * @return ImageLineitem
     */
    function cloneLineItem($lineitemid)
    {
        /**
         * @var AbstractImagelineitem $lineitem
         */
        $lineitem = $this->getLineItem($lineitemid);

        // do not clone a not existing line item.
        if ($lineitem == NULL) {
            return null;
        }

        /**
         * @var ImageLineitemFactory $imageLineItemFactory
         */
        $imageLineItemFactory = ImageLineitemFactory::getInstance();
        $newLineitem = $imageLineItemFactory->copyLineItem($this->getId(), $lineitem);

        $newLineitem->setQuantity(1);

        $this->_updateLineItemContainer();

        return $newLineitem;
    }

    /**
     * adds an image to the cart and checks if this action is actually allowed
     * @param $foldername
     * @param $filename
     * @param int $count
     * @param null $typeid
     * @param bool $mergeNewLineItem defines if we need to merge the new line item with an existing one of the same type.
     * @return AbstractImagelineitem|null
     * @throws Exception
     */

    function addItem($foldername, $filename, $count = 1, $typeid = NULL, $mergeNewLineItem = true, $addQuantity = true)
    {
        $lineitem = $this->_addItemUnchecked($foldername, $filename, $count, $typeid, $mergeNewLineItem, $addQuantity);

        $this->_updateLineItemContainer();

        return $lineitem;
    }

    /**
     * The entries of a bulk add which can be added at all: every entry with a folder, a file, a
     * format and a quantity above 0, an image in a format once with its quantities summed up,
     * and no more than MAX_BULK_ADD_ITEMS of them. What the caller does next is its own: the
     * batch adds them (addItems()), the cart API looks at them with checkItem() before it makes
     * a cart for a visitor who has none.
     *
     * @param array $items list of arrays with the keys folder, file, imagetypeid and quantity
     *
     * @return array<string, array{folder: string, file: string, imagetypeid: int, quantity: int}>
     */
    public static function aggregateItems(array $items): array
    {
        $aggregated = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $folder = isset($item['folder']) ? (string) $item['folder'] : '';
            $file = isset($item['file']) ? (string) $item['file'] : '';
            $typeid = isset($item['imagetypeid']) ? (int) $item['imagetypeid'] : 0;
            $quantity = isset($item['quantity']) ? (int) $item['quantity'] : 0;

            if ($folder === '' || $file === '' || $typeid <= 0 || $quantity <= 0) {
                continue;
            }

            $key = $folder . '|' . $file . '|' . $typeid;

            if (!isset($aggregated[$key])) {
                if (count($aggregated) >= self::MAX_BULK_ADD_ITEMS) {
                    break;
                }
                $aggregated[$key] = ['folder' => $folder, 'file' => $file, 'imagetypeid' => $typeid, 'quantity' => 0];
            }

            $aggregated[$key]['quantity'] += $quantity;
        }

        return $aggregated;
    }

    /**
     * Adds several images in one go.
     *
     * The single add writes the line item container after every image. With a
     * selection of dozens of images that would repeat the container update and
     * the price calculation for each of them, so the container is written once
     * for the whole batch here.
     *
     * Every entry is checked exactly like a single add. An entry which fails the
     * checks does not stop the batch; its message is collected and returned so
     * the caller can report it.
     *
     * The same image with the same image type may appear several times in the
     * batch. Those entries are summed up first: the lookup of an existing line
     * item works on the line items loaded with the cart, so a duplicate would
     * otherwise end up as a second line item instead of a higher quantity.
     *
     * @param array $items list of arrays with the keys folder, file, imagetypeid and quantity
     *
     * @return array with the keys 'added' (number of entries added), 'errors' (list of messages)
     *               and 'failed' (list of ['folder' => ..., 'file' => ...], each image once, which could not be added)
     */
    public function addItems(array $items): array
    {
        $aggregated = self::aggregateItems($items);

        $added = 0;
        $errors = [];
        $failed = [];

        foreach ($aggregated as $item) {
            try {
                $this->_addItemUnchecked($item['folder'], $item['file'], $item['quantity'], $item['imagetypeid'], true, true);
                $added++;
            } catch (\Exception $e) {
                $errors[] = $item['folder'] . '/' . $item['file'] . ': ' . $e->getMessage();
                $failed[$item['folder'] . '|' . $item['file']] = ['folder' => $item['folder'], 'file' => $item['file']];
            }
        }

        $this->_updateLineItemContainer();

        return ['added' => $added, 'errors' => $errors, 'failed' => array_values($failed)];
    }

    /**
     * Whether an image may be put into a cart in a format, and why not: the names are texts, the
     * visitor may buy the image (ImageAccess::canBuyNamed(), the event asked before the file),
     * and the format is a published one of its set - the fallback of the set without one. It
     * reads no cart and makes none: the cart API asks it before it makes a cart for a visitor
     * who has none, so a request which buys nothing leaves no row and no cookie.
     *
     * @param mixed $foldername
     * @param mixed $filename
     * @param mixed $typeid
     * @throws \Exception when the image may not be added
     */
    public static function checkItem($foldername, $filename, $typeid)
    {

        if ($filename == NULL || $foldername == NULL) {
            throw new \Exception("can't add item with invalid file or folder name");
        }

        if (!is_string($foldername) || !is_string($filename)) {
            throw new \InvalidArgumentException("Can't create a file object with an object. Use plain Strings instead.");
        }

        /* security check BEGIN */
        // the event is asked before the file is looked for: a visitor who may not see the
        // event hears the same for every name, whether the event has a file of it or not
        $decision = ImageAccess::getInstance()->canBuyNamed($foldername, $filename);
        if (!$decision->allowed) {
            throw new \Exception(match ($decision->reason) {
                Reason::NOT_PUBLISHED => "the item you try to add is not published.",
                Reason::NOT_VISIBLE => "the item you try to add is not visible for you. You might want to login first.",
                Reason::LOCKED => "the item you try to add is not accessible. You might need to enter a password to unlock the folder first.",
                default => "the item you try to add is not cartable.",
            });
        }

        /**
         * @var FileFactory $fileFactory
         */
        $fileFactory = FileFactory::getInstance();
        $file = $fileFactory->getFile($foldername, $filename);

        /* check of the folder allows the type id. take the first type if not specific type was given. */

        /* @var ImageType $imagetype */
        $imageType = NULL;

        // only a published format of the set made for the file: the request can name any id
        if ($typeid == NULL) {
            $imageType = $file->getImageTypeSet()->getFallbackImageType($file->getType());
        } else {
            $imageType = $file->getImageTypeSet()->getOrderableImageType($typeid, $file->getType());
        }

        if ($imageType == NULL) {
            throw new \Exception("the image type you specified for the new item is invalid. Reason for this can be that there is not image type set, no image type set image type assignments or the image type set does not contain the image type");
        }

        /* security check END */
    }

    /**
     * Does the work of addItem() without writing the line item container. The
     * caller has to do that once it is done adding.
     *
     * @param $foldername
     * @param $filename
     * @param int $count
     * @param null $typeid
     * @param bool $mergeNewLineItem
     * @param bool $addQuantity
     * @return AbstractImagelineitem|null
     * @throws \Exception
     */
    private function _addItemUnchecked($foldername, $filename, $count, $typeid, $mergeNewLineItem, $addQuantity)
    {
        self::checkItem($foldername, $filename, $typeid);

        /**
         * @var ImageLineitemFactory $imageLineItemFactory
         */
        $imageLineItemFactory = ImageLineitemFactory::getInstance();


        $lineitem = $this->getLineItemByFileAndType($foldername, $filename, $typeid);

        // before anything is written: the quantity the line has afterwards
        $newQuantity = $lineitem !== null && $mergeNewLineItem && $addQuantity ? $lineitem->getQuantity() + $count : $count;
        if ($newQuantity > self::MAX_QUANTITY || $count < 0) {
            throw new \Exception("the quantity is below 0 or above the maximum.");
        }

        if ($lineitem == null || $mergeNewLineItem == false) {
            $lineitem = $imageLineItemFactory->createLineitem($this->getId(), $foldername, $filename, $typeid, $count);
        } else {
            $lineitem->setQuantity($addQuantity?$lineitem->getQuantity() + $count : $count);
        }

        if ($count == 0) {
            $this->deleteLineItem($lineitem->getId());
            $lineitem = null;
        }

        return $lineitem;

    }

    /**
     * tries to find a line item in the database
     *
     * @param $foldername
     * @param $filename
     * @param $imagetypeid
     *
     * @return null|AbstractImagelineitem
     */
    public function getLineItemByFileAndType($foldername, $filename, $imagetypeid)
    {
        foreach($this->getLineItems() as $lineitem) {
            /**
             * @var AbstractImagelineitem $lineitem
             */
            // names are texts: the image `1.jpg` of the event `7` is not the one of the event `007`
            if ((string) $lineitem->getFolderName() === (string) $foldername && (string) $lineitem->getFileName() === (string) $filename && $lineitem->getImageType()->getId()==$imagetypeid) {
                return $lineitem;
            }
        }
        return null;
    }

    /**
     * @param int $statusid
     */
    public function setStatus($statusid)
    {
        $this->_lineitemcontainer->statusid = $statusid;
        $this->_storeLineItemContainer();
    }

    /**
     * @return int
     */
    public function getStatus() {
        return $this->_lineitemcontainer->statusid;
    }

    public function _deleteLineItemsOfDeletedImages()
    {

        $obsoleteImageLineItemIds = [];

        foreach ($this->getLineItems() as $lineitem) {

             $file = null;
             try {
                $file = $lineitem->getFile();
             } catch (\InvalidArgumentException $e) {

             }
             if ($file == null) {
                 // the image was deleted while this item is in the art.
                 $obsoleteImageLineItemIds[] = $lineitem->getId();
             }
        }

        $this->deleteLineItems($obsoleteImageLineItemIds);
    }

    public function isNewsletterOptIn() {
        return $this->_lineitemcontainer->newsletter_optin == 1;
    }

    public function setNewsletterOptIn(bool $optin) {
        $this->_lineitemcontainer->newsletter_optin = $optin ? 1 : 0;
        $this->_storeLineItemContainer();
    }
}
