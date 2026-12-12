<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Port\DatesInterface;

defined('ABSPATH') || exit;

/**
 * A date for the visitor on WordPress: wp_date(), which writes a moment in the time zone of
 * the site (Settings - General - Timezone) with the names of the month and the weekday in the
 * language of the page.
 *
 * What a date looks like is the site's to say, not a language file's of the plugin: the two
 * kinds of date the application knows are written in the date format of the site (Settings -
 * General - Date Format), as WordPress writes the date of a post. On Joomla a language says it
 * with a format of its own; the plugin has such a file for two languages, and a site of
 * WordPress speaks one of two hundred - an American site would read a British date
 * (source/documentation_internal/decisions/output-contract.md).
 *
 * The dates of an order are asked for with the keys Joomla's languages know for them: the day
 * (`DATE_FORMAT_LC3`, the list of orders; `DATE_FORMAT_LC4`, the date of an event in the sales
 * statistics) and the day with the time (`DATE_FORMAT_LC2`, the card
 * of the status; `DATE_FORMAT_LC5`, the record lines of a form of the backend). They are no keys
 * of the plugin, so they are read here as what they mean - the
 * date format of the site, and that with its time format (Settings - General - Time Format) -,
 * in the time zone of the site (decision of #2152, slice 4). `c` is the moment as ISO 8601 for
 * a `datetime` attribute and stays a format of PHP: machine readable, with the offset of the site.
 */
final class WordPressDates implements DatesInterface
{
    /** What WordPress writes into the option of a new site: the format of a site whose option is empty. */
    private const FORMAT_OF_A_NEW_SITE = 'F j, Y';

    /** What WordPress writes into the time format of a new site. */
    private const TIME_FORMAT_OF_A_NEW_SITE = 'g:i a';

    /** The key of Joomla's languages for a day, as the list of orders asks for it. */
    private const ORDER_DAY = 'DATE_FORMAT_LC3';

    /** The key of Joomla's languages for a short day, as the events of the sales statistics ask for it. */
    private const SHORT_DAY = 'DATE_FORMAT_LC4';

    /** The key of Joomla's languages for a day with its time, as the card of the status asks for it. */
    private const ORDER_DAY_AND_TIME = 'DATE_FORMAT_LC2';

    /**
     * The key of Joomla's languages for a day with its time as the record lines of a form of the
     * backend ask for it (when a record was created and changed, form/record).
     */
    private const RECORD_DAY_AND_TIME = 'DATE_FORMAT_LC5';

    /**
     * The moment is read as UTC, as the application stores it. An empty moment and one PHP
     * cannot read give no date.
     */
    public function format(string $moment, string $format): string
    {
        if (trim($moment) === '') {
            return '';
        }

        try {
            $utc = new \DateTimeImmutable($moment, new \DateTimeZone('UTC'));
        } catch (\Exception $unreadable) {
            return '';
        }

        $text = wp_date(self::letters($format), $utc->getTimestamp());

        return $text === false ? '' : $text;
    }

    /**
     * The moment as it is: read and written in UTC, so the time zone of the site moves nothing -
     * the date taken of an image is the time of the camera.
     */
    public function formatAsItIs(string $moment, string $format): string
    {
        if (trim($moment) === '') {
            return '';
        }

        try {
            $utc = new \DateTimeZone('UTC');
            $time = new \DateTimeImmutable($moment, $utc);
        } catch (\Exception $unreadable) {
            return '';
        }

        $text = wp_date(self::letters($format), $time->getTimestamp(), $utc);

        return $text === false ? '' : $text;
    }

    /**
     * The format in the letters of PHP's date(), which wp_date() reads.
     *
     * - The day: the date format of the site.
     * - The day with its weekday: the same with the short weekday and a comma in front ("Fri,
     *   October 2, 2026"), unless the format of the site names the weekday itself.
     * - The dates of an order and of a record of the backend: the day, and the day with the
     *   time, both of the site.
     * - Anything else is a format of the caller: the text the language files of the plugin have
     *   under the key, or the format as it is written.
     */
    private static function letters(string $format): string
    {
        if ($format === self::DAY) {
            return self::ofTheSite();
        }
        if ($format === self::DAY_WITH_WEEKDAY) {
            return self::withWeekday(self::ofTheSite());
        }
        if ($format === self::ORDER_DAY || $format === self::SHORT_DAY) {
            return self::ofTheSite();
        }
        if ($format === self::ORDER_DAY_AND_TIME || $format === self::RECORD_DAY_AND_TIME) {
            return self::ofTheSite() . ' ' . self::timeOfTheSite();
        }

        return Container::translator()->t($format);
    }

    private static function ofTheSite(): string
    {
        $format = (string) get_option('date_format');

        return $format !== '' ? $format : self::FORMAT_OF_A_NEW_SITE;
    }

    private static function timeOfTheSite(): string
    {
        $format = (string) get_option('time_format');

        return $format !== '' ? $format : self::TIME_FORMAT_OF_A_NEW_SITE;
    }

    private static function withWeekday(string $format): string
    {
        // a letter behind a backslash is written as it is and names no part of the date
        $parts = (string) preg_replace('/\\\\./su', '', $format);

        return strpbrk($parts, 'Dl') !== false ? $format : 'D, ' . $format;
    }
}
