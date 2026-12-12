<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library;
use Svenbluege\Component\Eventgallery\Administrator\Table\OrderstatusTable;
use Svenbluege\Component\Eventgallery\Site\Library\Database\DatabaseObject;
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;

defined('ABSPATH') || exit;

/**
* types:
*   0   order
*   1   shipping
*   2   payment
*/
class OrderStatus extends DatabaseObject
{


    const TYPE_ORDER = 0;
    const TYPE_SHIPPING = 1;
    const TYPE_PAYMENT = 2;

    const TYPE_PAYMENT_PAID = 9;
    const TYPE_SHIPPING_SHIPPED = 7;

    /** The installed statuses of an order which end it without a payment (the sales statistics leave them out of "not paid yet"). */
    const TYPE_ORDER_REFUSED = 2;
    const TYPE_ORDER_CANCELED = 3;
    const TYPE_PAYMENT_NOT_PAID = 8;

    /**
     * @var OrderstatusTable
     */
    protected $_object = NULL;
    protected $_object_id = NULL;
    protected $_ls_displayname = NULL;
    protected $_ls_description = NULL;


    public function __construct($object)
    {
        if (!is_object($object)) {
            throw new \InvalidArgumentException("Can't initialize OrderStatus object because of a missing Data Object.");
        }

        $this->_object = $object;
        $this->_object_id = $object->id;

        if ($this->_object != null) {
            $this->_ls_displayname = new Localizablestring($this->_object->displayname);
            $this->_ls_description = new Localizablestring($this->_object->description);
        }

        parent::__construct();
    }



    /**
     * @return string the id of the image type
     */
    public function getId()
    {
        return $this->_object->id;
    }


    /**
     * @return string display name of the image type
     */
    public function getName()
    {
        return $this->_object->name;
    }

    /**
     * @return string display name of the image type
     */
    public function getDisplayName()
    {
        if ($this->_ls_displayname == null) {
            return "";
        }
        return $this->_ls_displayname->get();
    }

    /**
     * @return string display name of the image type
     */
    public function getDescription()
    {
        if ($this->_ls_description == null) {
            return "";
        }
        return $this->_ls_description->get();
    }

    /**
     * @return bool
     */
    public function isDefault()
    {
        return $this->_object->default == 1 ? true : false;
    }

    /**
     * Do change the main attributes of a system managed order status.
     *
     * @return bool
     */
    public function isSystemManaged() {
        return $this->_object->systemmanaged ==1? true: false;
    }

    public function getType(){
        return $this->_object->type;
    }

    public function getOrdering(){
        return $this->_object->ordering;
    }

    public function getHightlightColor() {
        if (empty($this->_object->highlightcolor)) {
            return "";
        }
        return $this->_object->highlightcolor;
    }

    /**
     * Suggested colours of the statuses Event Gallery installs (ids 1 to 9, see install.mysql.sql),
     * for a status whose highlight colour is not set: new blue, refused red, canceled and not
     * shipped grey, in progress violet, not paid amber, completed, paid and shipped green.
     */
    const SUGGESTED_COLORS = [
        1 => '#2a69b8',
        2 => '#c52827',
        3 => '#5b6570',
        4 => '#7c5cc4',
        5 => '#3d7a4c',
        6 => '#8a929a',
        7 => '#3d7a4c',
        8 => '#b86e00',
        9 => '#3d7a4c',
    ];

    /**
     * The colour the backend marks this status with: its highlight colour, or the suggested colour
     * of an installed status, or an empty string (the page uses a neutral colour then).
     *
     * The highlight colour comes from a colour field, but it ends up in a style attribute, so
     * only a hex colour is taken.
     */
    public function getMarkerColor(): string
    {
        $color = trim($this->getHightlightColor());
        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color)) {
            return $color;
        }

        return self::SUGGESTED_COLORS[(int)$this->getId()] ?? '';
    }

}
