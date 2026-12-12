<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition;

use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;

defined('ABSPATH') || exit;

/**
 * Counts how many items of one or more image types are in the cart and
 * compares that number against a fixed value.
 *
 * Two of these conditions inside an AND group express a rule like
 * "the cart contains 5 images of image type A and 1 image of image type B".
 * With the operator ">=" and the value 1 it becomes the simple
 * "contains a specific image type" condition.
 */
class ImageTypeQuantityCondition extends AbstractCondition
{
    const TYPE = 'cart.imagetype.quantity';

    /**
     * @param \Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer $lineitemcontainer
     *
     * @return bool
     */
    public function matches($lineitemcontainer)
    {
        $imagetypeids = $this->toArray($this->get('imagetypeid', $this->get('imagetypeids')));

        // a condition without an image type cannot be evaluated in a meaningful
        // way. Treat it as not matching so a half configured rule never hands
        // out a discount by accident.
        if (count($imagetypeids) == 0) {
            return false;
        }

        $quantity = 0;

        /** @var ImageLineitem $lineitem */
        foreach ($lineitemcontainer->getLineItems() as $lineitem) {
            $imagetype = $lineitem->getImageType();
            if ($imagetype == null) {
                continue;
            }

            if (in_array((string)$imagetype->getId(), $imagetypeids)) {
                $quantity += $lineitem->getQuantity();
            }
        }

        return $this->compare($quantity, $this->getValue());
    }
}
