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
 * Restricts a promotion to carts containing images of certain events. Set
 * "mode" to "only" if every single line item has to belong to one of the
 * given folders, otherwise a single matching image is enough.
 */
class FolderCondition extends AbstractCondition
{
    const TYPE = 'cart.folder';

    const MODE_CONTAINS = 'contains';
    const MODE_ONLY = 'only';

    /**
     * @param \Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer $lineitemcontainer
     *
     * @return bool
     */
    public function matches($lineitemcontainer)
    {
        $folders = $this->toArray($this->get('folder', $this->get('folders')));

        if (count($folders) == 0) {
            return false;
        }

        $onlyMode = strtolower((string)$this->get('mode', self::MODE_CONTAINS)) === self::MODE_ONLY;

        $lineitems = $lineitemcontainer->getLineItems();

        // an empty cart can never be limited to a folder.
        if (count($lineitems) == 0) {
            return false;
        }

        $found = false;

        /** @var ImageLineitem $lineitem */
        foreach ($lineitems as $lineitem) {
            // a folder name is a text: the promotion of the event `7` is not one of the event `007`
            $isMatch = in_array((string) $lineitem->getFolderName(), $folders, true);

            if ($isMatch) {
                $found = true;
            } elseif ($onlyMode) {
                return false;
            }
        }

        return $found;
    }
}
