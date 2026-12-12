<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

defined('ABSPATH') || exit;

/**
 * Joomla's whole numbers (type integer): a list whose options are the numbers from `first` to
 * `last` by `step`, after the options of the XML. A step of 0, or one which never reaches `last`,
 * offers no number, as Joomla's IntegerField does.
 */
final class IntegerField extends ListField
{
    protected $type = 'Integer';

    protected function options(): array
    {
        $first = (int) (string) $this->element['first'];
        $last = (int) (string) $this->element['last'];
        $step = (int) (string) $this->element['step'];

        $numbers = [];
        if ($step !== 0 && !($first < $last && $step < 0) && !($first > $last && $step > 0)) {
            for ($i = $first; $step < 0 ? $i >= $last : $i <= $last; $i += $step) {
                $numbers[] = [(string) $i, (string) $i, 'disable' => false, 'class' => '', 'onclick' => ''];
            }
        }

        return array_merge(parent::options(), $numbers);
    }
}
