<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * A moment as words for the visitor: the date of an event in the head of its page, in a card,
 * in the description a social network reads (Helper\EventMeta).
 *
 * Three things about such a date are the platform's and not the application's: the names of
 * the months and the weekdays in the language of the page, the time zone the visitor reads a
 * moment in - the database holds it in UTC -, and what a date looks like at all. On Joomla a
 * language says the last with a format in its language file, and the application has two of
 * them; on WordPress the site owner says it once for the whole site (Settings - General - Date
 * Format). So the application names the kind of date it wants, and the platform writes it
 * (Platform\Joomla\JoomlaDates; the adapter of the plugin, Platform\WordPressDates).
 *
 * Shared code never calls date() or a class of a platform for a date a visitor reads; a moment
 * it only compares or stores is a DateTimeImmutable in UTC and needs no port.
 */
interface DatesInterface
{
    /**
     * The day without its weekday: "2 October 2026", "2. Oktober 2026" - the date of an event in
     * a card or a list. The value is the language key under which a language of Joomla writes
     * the format.
     */
    public const DAY = 'COM_EVENTGALLERY_EVENT_DATE_FORMAT_SHORT';

    /**
     * The day with its short weekday: "Fri, 2 October 2026", "Fr, 2. Oktober 2026" - the date in
     * the head of an event page.
     */
    public const DAY_WITH_WEEKDAY = 'COM_EVENTGALLERY_EVENT_DATE_FORMAT';

    /**
     * The moment in the language and the time zone of the visitor.
     *
     * @param string $moment the moment as the database holds it, in UTC: "2026-10-02 00:00:00".
     *                       The caller leaves out a record without a date - an empty moment is
     *                       not "no date" to every platform
     * @param string $format DAY or DAY_WITH_WEEKDAY; or, for a caller with a format of its own, a
     *                       language key whose text is a format in the letters of PHP's date(),
     *                       or such a format itself
     * @return string the date as plain text, not escaped
     */
    public function format(string $moment, string $format): string;

    /**
     * A moment without a time zone in the language of the visitor, as it is: the time a camera
     * took an image, which is the time of the camera and is shown without a conversion into the
     * time zone of the visitor.
     *
     * @param string $moment "2025-10-03 15:55:12", a time without a zone
     * @param string $format as for format(); a language key whose text is a format in the letters
     *                       of PHP's date() (DATE_FORMAT_LC5: the day with the time)
     * @return string the date as plain text, not escaped
     */
    public function formatAsItIs(string $moment, string $format): string;
}
