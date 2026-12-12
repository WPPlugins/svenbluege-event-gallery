<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library;
use \stdClass;
use Svenbluege\Component\Eventgallery\Administrator\Table\ServicelineitemTable;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\PaymentMethodFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\PromotionFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ShippingMethodFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\SurchargeMethodFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\PaymentMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\ShippingMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\SurchargeMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\UnavailablePaymentMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\UnavailableShippingMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\UnavailableSurchargeMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Promotion;

defined('ABSPATH') || exit;


class ServiceLineitem extends Lineitem
{

    const TYPE_SHIPINGMETHOD = 1;
    const TYPE_PAYMENTMETHOD = 2;
    const TYPE_SURCHARGE = 3;
    const TYPE_PROMOTION = 4;

    /**
     * @var ServicelineitemTable
     */
    protected $_lineitem = null;

    protected $_data = null;

    /**
     * @var string
     */
    protected $_lineitem_table = 'Servicelineitem';

    /**
     * creates the lineitem object. The given $lineitem can be an \stdClass object or a id of a line item.
     * This is necessary since a lineitemcontainer can already preload it's line items with a single query.
     *
     * @param $lineitem
     */
    function __construct($lineitem)
    {
        parent::__construct($lineitem);
    }

    /**
     * @return PaymentMethod|ShippingMethod|SurchargeMethod|Promotion
     */
    public function getMethod() {

        /*
         * A method whose row was deleted in the back end is not known to its factory any more (the
         * factory has a stand-in only for a row whose plugin is gone). The orders which used it
         * still refer to it, and their mails and order pages ask it for its name, their status
         * changes for their hooks and mails: a stand-in built from what this line item keeps of
         * the method answers instead. It is never eligible, so a cart drops it.
         */
        if ($this->isPaymentMethod()) {
            /**
             * @var PaymentMethodFactory $paymentMethodFactory
             */

            $paymentMethodFactory = PaymentMethodFactory::getInstance();
            return $paymentMethodFactory->getMethodById($this->_lineitem->methodid, false)
                ?? new UnavailablePaymentMethod($this->describeTheDeletedMethod());
        }

        if ($this->isShippingMethod()) {
            /* @var ShippingMethodFactory $shippingMethodFactory */
            $shippingMethodFactory = ShippingMethodFactory::getInstance();
            return $shippingMethodFactory->getMethodById($this->_lineitem->methodid, false)
                ?? new UnavailableShippingMethod($this->describeTheDeletedMethod());
        }

        if ($this->isSurcharge()) {
            /* @var SurchargeMethodFactory $surchargeFactory */
            $surchargeFactory = SurchargeMethodFactory::getInstance();
            return $surchargeFactory->getMethodById($this->_lineitem->methodid, false)
                ?? new UnavailableSurchargeMethod($this->describeTheDeletedMethod());
        }

        if ($this->isPromotion()) {
            /* @var PromotionFactory $promotionFactory */
            $promotionFactory = PromotionFactory::getInstance();
            return $promotionFactory->getPromotionById($this->_lineitem->methodid, false);
        }

        return null;

    }

    function getName() {
        return $this->_lineitem->name;
    }

    function getDisplayName() {
        if ($this->getMethod())  {
            return $this->getMethod()->getDisplayName();
        }
        return "undefined";
    }

    function getDescription() {
        if ($this->getMethod()) {
            return $this->getMethod()->getDescription();
        }
        return "undefined";
    }


    /**
     * @return bool
     */
    public function isShippingMethod() {
        return $this->_lineitem->type==self::TYPE_SHIPINGMETHOD?true:false;
    }

    /**
     * @return bool
     */
    public function isSurcharge() {
        return $this->_lineitem->type==self::TYPE_SURCHARGE?true:false;
    }

    /**
     * @return bool
     */
    public function isPaymentMethod() {
        return $this->_lineitem->type==self::TYPE_PAYMENTMETHOD?true:false;
    }

    /**
     * @return bool
     */
    public function isPromotion() {
        return $this->_lineitem->type==self::TYPE_PROMOTION?true:false;
    }

    /**
     * @return mixed|null
     */
    public function getData()
    {
        if (null == $this->_data) {
            if ($this->_lineitem->data == null) {
                $this->_data = new \stdClass();
            } else {
                $this->_data = json_decode($this->_lineitem->data);
            }
        }

        return $this->_data;
    }

    public function setData($key, $value) {

        $this->getData()->$key = $value;
        $this->_lineitem->data = json_encode($this->_data);
        $this->_store();
        $this->_data = null;
    }

    /**
     * The row of a method as this line item remembers it: id, name, price and tax rate at the
     * time of the order. The checkout does not copy the display name and the description of the
     * method into the line item (the columns exist, but stay empty), so the internal name of the
     * method stands in for the display name. Mails stay switched on, so that the buyer still gets
     * the paid and shipped mails of an order whose method was deleted.
     */
    private function describeTheDeletedMethod(): stdClass
    {
        $item = new stdClass();
        $item->id = $this->_lineitem->methodid;
        $item->name = $this->_lineitem->name;
        $item->displayname = !empty($this->_lineitem->displayname) ? $this->_lineitem->displayname : $this->_lineitem->name;
        $item->description = !empty($this->_lineitem->description) ? $this->_lineitem->description : '';
        $item->price = $this->_lineitem->singleprice;
        $item->price_percentaged = 0;
        $item->taxrate = $this->_lineitem->taxrate;
        $item->currency = $this->_lineitem->currency;
        $item->published = 0;
        $item->default = 0;
        $item->ordering = 0;
        $item->sendmail = 1;
        $item->supportsdigital = 0;
        $item->needsaddressdata = 0;
        $item->data = '{}';
        $item->classname = '';

        return $item;
    }

    /**
     * updates the price attributes of the service line item to match
     * the price of the method.
     * @param $lineitemcontainer
     */
    public function recalculate($lineitemcontainer) {
        $method = $this->getMethod();

        $singleprice = $method->getPrice($lineitemcontainer)->getAmount();
        $this->_lineitem->singleprice = $singleprice;
        $this->_lineitem->price = $this->getQuantity() * $singleprice;
        $this->_lineitem->taxrate = $method->getTaxrate();
        $this->_store();
    }


}
