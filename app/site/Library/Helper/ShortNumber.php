<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * A percentage, a tax rate or a count as the lists of the backend write it, on every platform:
 * at most two decimals and no trailing zeros, with the decimal separator of the language
 * (DECIMALS_SEPARATOR of the translator port; "." while the language has none) - 19.00 is "19",
 * 2.50 is "2.5". The method lists, the promotions and the format screens use it
 * (Method\MethodListData::number(), Format\FormatListData).
 */
final class ShortNumber
{
    public static function text(float $value): string
    {
        $text = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
        $separator = Container::translator()->t('DECIMALS_SEPARATOR');

        return str_replace('.', $separator === 'DECIMALS_SEPARATOR' || $separator === '' ? '.' : $separator, $text);
    }
}
