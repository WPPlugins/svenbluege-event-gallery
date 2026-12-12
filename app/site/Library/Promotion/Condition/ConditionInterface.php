<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition;

use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;

defined('ABSPATH') || exit;

/**
 * A single node of a promotion condition tree. Both leaf conditions and
 * groups implement this so a group can hold any mixture of the two.
 */
interface ConditionInterface
{
    /**
     * Returns true if the given cart or order fulfills this condition.
     *
     * @param LineitemContainer $lineitemcontainer
     *
     * @return bool
     */
    public function matches($lineitemcontainer);
}
