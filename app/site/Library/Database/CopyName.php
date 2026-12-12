<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Database;

defined('ABSPATH') || exit;

/**
 * The name of a record saved as a copy (Save as Copy of a backend form): "Logo (2)", the first
 * such name no record of its table has, so that the lists and the selects never show two records
 * of the same name. The models of the Joomla backend ask it (Model\SaveAsCopyTrait), and so does
 * the record of a watermark (Watermark\WatermarkRecord::copy()) on every platform.
 * concepts/backend-design.md, "Forms".
 */
final class CopyName
{
    /**
     * "Logo (2)", "Logo (3)", ... - the first name none of the names has. The counting is the one
     * of Joomla's StringHelper::increment() (a number in brackets at the end counts up, else
     * " (2)" is appended): shared code names no package of the Joomla Framework but Database and
     * Registry (architecture/platform-abstraction.md, "The boundary is tested").
     *
     * @param string[] $names the names the records of the table have; compared as they are,
     *                        case included
     */
    public static function nameOfACopy(string $name, array $names): string
    {
        do {
            $name = self::increment($name);
        } while (\in_array($name, $names, true));

        return $name;
    }

    /**
     * The next name of StringHelper::increment() in its default style: "Logo" is "Logo (2)",
     * "Logo (2)" is "Logo (3)", and "Logo(2)" - the older form without the space - "Logo(3)".
     */
    private static function increment(string $name): string
    {
        if (preg_match('#\((\d+)\)$#', $name, $matches)) {
            return (string) preg_replace('#\(\d+\)$#', sprintf('(%d)', $matches[1] + 1), $name);
        }

        return $name . sprintf(' (%d)', 2);
    }
}
