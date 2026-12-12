<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Administrator\Library\Downloadlog\DownloadlogYears;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Downloadlog;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * A filter of the download log (type downloadlogfilter, admin/forms/filter_downloadlog.xml), after
 * the options the XML defines:
 *
 * - kind="type": the types of an entry by their words ("Download - large image", "Purchase", ...)
 * - kind="month": the twelve months by their names in the language of the backend (Joomla's keys
 *   JANUARY ... DECEMBER, which a platform without Joomla answers itself)
 * - kind="year": the current year and the years the log has entries of, newest first
 *   (Downloadlog\DownloadlogYears)
 *
 * The Joomla field of the component is a shell over choices() (concepts/download-log.md).
 */
final class DownloadlogfilterField extends ListField
{
    private const MONTHS = ['JANUARY', 'FEBRUARY', 'MARCH', 'APRIL', 'MAY', 'JUNE', 'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DECEMBER'];

    protected $type = 'downloadlogfilter';

    protected function options(): array
    {
        return array_merge(parent::options(), self::asOptions(self::choices((string) $this->element['kind'])));
    }

    /**
     * @param string $kind type, month or year; none for another
     *
     * @return array<int, array{0: string, 1: string}> the value and the text of each option the
     *         list adds to the options of its XML
     */
    public static function choices(string $kind): array
    {
        $translator = Container::translator();
        $choices = [];
        switch ($kind) {
            case 'type':
                foreach (Downloadlog::$TYPES as $type => $key) {
                    $choices[] = [(string) $type, $translator->t($key)];
                }
                break;

            case 'month':
                foreach (self::MONTHS as $i => $month) {
                    $choices[] = [(string) ($i + 1), $translator->t($month)];
                }
                break;

            case 'year':
                foreach (DownloadlogYears::current()->offered() as $year) {
                    $choices[] = [(string) (int) $year, (string) (int) $year];
                }
                break;
        }

        return $choices;
    }
}
