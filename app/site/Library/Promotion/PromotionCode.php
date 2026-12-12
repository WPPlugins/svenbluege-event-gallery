<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Promotion;

defined('ABSPATH') || exit;

/**
 * One code that unlocks a promotion.
 *
 * A promotion can carry any number of codes, which is what makes a campaign of
 * personalized codes possible without duplicating the promotion itself. The
 * redemption limits live here rather than on the promotion, so every recipient
 * of a personalized code gets their own allowance.
 */
class PromotionCode
{
    /**
     * @var \stdClass
     */
    protected $_object;

    /**
     * The promotion this code belongs to. Set by the factory once both objects
     * exist.
     *
     * @var Promotion|null
     */
    protected $_promotion = null;

    /**
     * @param \stdClass $object
     */
    public function __construct($object)
    {
        if (!is_object($object)) {
            throw new \InvalidArgumentException("Can't create a promotion code without a valid data object.");
        }

        $this->_object = $object;
    }

    /**
     * @return int
     */
    public function getId()
    {
        return (int)$this->_object->id;
    }

    /**
     * @return int
     */
    public function getPromotionId()
    {
        return (int)$this->_object->promotionid;
    }

    /**
     * @return string
     */
    public function getCode()
    {
        return trim((string)$this->_object->code);
    }

    /**
     * @param Promotion $promotion
     */
    public function setPromotion($promotion)
    {
        $this->_promotion = $promotion;
    }

    /**
     * @return Promotion|null
     */
    public function getPromotion()
    {
        return $this->_promotion;
    }

    /**
     * A single code can be switched off without touching the promotion or the
     * other codes of the same campaign.
     *
     * @return bool
     */
    public function isPublished()
    {
        return $this->_object->published == 1;
    }

    /**
     * How often this code may be used in total. Zero means unlimited.
     *
     * @return int
     */
    public function getMaxRedemptions()
    {
        return (int)$this->_object->maxredemptions;
    }

    /**
     * How often a single customer may use this code. Zero means unlimited.
     *
     * @return int
     */
    public function getMaxRedemptionsPerUser()
    {
        return (int)$this->_object->maxredemptionsperuser;
    }

    /**
     * @return int
     */
    public function getRedemptionCount()
    {
        return (int)$this->_object->redemptioncount;
    }

    /**
     * @return bool
     */
    public function hasRedemptionsLeft()
    {
        if ($this->getMaxRedemptions() <= 0) {
            return true;
        }

        return $this->getRedemptionCount() < $this->getMaxRedemptions();
    }

    /**
     * Use this method never in your source code. This is only for factories.
     *
     * @return \stdClass
     */
    public function _getInternalDataObject()
    {
        return $this->_object;
    }
}
