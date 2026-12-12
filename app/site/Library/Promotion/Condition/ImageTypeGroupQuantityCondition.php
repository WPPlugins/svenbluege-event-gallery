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
 * Counts the items belonging to one or more image type groups. Useful when a
 * promotion should cover a whole family of image types without having to list
 * every single one of them.
 */
class ImageTypeGroupQuantityCondition extends AbstractCondition
{
    const TYPE = 'cart.imagetypegroup.quantity';

    /**
     * @param \Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer $lineitemcontainer
     *
     * @return bool
     */
    public function matches($lineitemcontainer)
    {
        $groupids = $this->toArray($this->get('imagetypegroupid', $this->get('imagetypegroupids')));

        if (count($groupids) == 0) {
            return false;
        }

        $quantity = 0;

        /** @var ImageLineitem $lineitem */
        foreach ($lineitemcontainer->getLineItems() as $lineitem) {
            $imagetype = $lineitem->getImageType();
            if ($imagetype == null) {
                continue;
            }

            $group = $imagetype->getImageTypeGroup();
            if ($group == null) {
                continue;
            }

            if (in_array((string)$group->getId(), $groupids)) {
                $quantity += $lineitem->getQuantity();
            }
        }

        return $this->compare($quantity, $this->getValue());
    }
}
