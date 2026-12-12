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
 * Compares the summed up price of all line items of one or more image types
 * against a fixed amount, for example "at least 100 EUR worth of prints".
 */
class ImageTypeSubtotalCondition extends AbstractCondition
{
    const TYPE = 'cart.imagetype.subtotal';

    /**
     * @param \Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer $lineitemcontainer
     *
     * @return bool
     */
    public function matches($lineitemcontainer)
    {
        $imagetypeids = $this->toArray($this->get('imagetypeid', $this->get('imagetypeids')));

        if (count($imagetypeids) == 0) {
            return false;
        }

        $subtotal = 0;

        /** @var ImageLineitem $lineitem */
        foreach ($lineitemcontainer->getLineItems() as $lineitem) {
            $imagetype = $lineitem->getImageType();
            if ($imagetype == null) {
                continue;
            }

            if (in_array((string)$imagetype->getId(), $imagetypeids)) {
                $subtotal += $lineitem->getPrice()->getAmount();
            }
        }

        return $this->compare($subtotal, $this->getValue());
    }
}
