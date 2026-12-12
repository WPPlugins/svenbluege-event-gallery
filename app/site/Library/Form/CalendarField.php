<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * A date and time (type calendar): one of the controls which are the platform's. Joomla prints
 * its own calendar with its scripts and the names of the months; the engine prints the input of
 * the browser, `datetime-local` (`date` with showtime="false"), in a div.field-calendar.
 *
 * The database holds a moment in UTC. The control shows it in the time zone of the visitor, as
 * Joomla's calendar does with the filter user_utc - the filter of a calendar which names none -
 * and server_utc; the default NOW is now. A moment which is no date, and the null date, show
 * nothing. The value of the field stays the one bound, as Joomla's.
 *
 * The filter user_utc (and server_utc) turns a posted moment back into UTC as
 * CalendarField::filter() does: a value which does not start with a number above 0 is empty, the
 * rest is read in the time zone of the visitor and written as `Y-m-d H:i:s`; a value which is no
 * date is empty. The visitor of WordPress has the time zone of the site, so both filters read
 * the same there; no form of ours names server_utc. Another filter keeps the value, and shows it
 * without a conversion (raw: the date taken of an image, the time of the camera). A format with
 * the seconds (`%S`) shows them, and the input steps by a second.
 */
final class CalendarField extends Field
{
    protected $type = 'Calendar';

    /** What the database holds for no date. */
    private const NULL_DATE = '0000-00-00 00:00:00';

    protected function control(): string
    {
        $withTime = (string) $this->element['showtime'] === 'true';
        // a format with the seconds (the date taken of an image, %S) keeps them: the input steps by a second
        $withSeconds = $withTime && str_contains((string) $this->element['format'], '%S');
        $value = $this->shown(is_scalar($this->value) ? (string) $this->value : '', $withTime, $withSeconds);
        $description = $this->translatedDescription();

        return "<div class=\"field-calendar\">\n"
            . '    <input type="' . ($withTime ? 'datetime-local' : 'date') . '"'
            . ' id="' . $this->id . '" name="' . $this->name . '" value="' . self::escape($value, ENT_QUOTES) . '"'
            . ($withSeconds ? ' step="1"' : '')
            . ' class="' . trim('form-control ' . $this->class) . '"'
            . ($description !== '' ? ' aria-describedby="' . $this->id . '-desc"' : '')
            . ($this->readonly ? ' readonly' : '')
            . ($this->disabled ? ' disabled' : '')
            . ($this->required ? ' required' : '')
            . ($this->onchange ? ' onchange="' . $this->onchange . '"' : '')
            . $this->renderDataAttributes()
            . " data-eg-calendar autocomplete=\"off\">\n"
            . "</div>\n";
    }

    /**
     * @return mixed '' for a value which is no moment; with user_utc or server_utc the moment in
     *               UTC, else the value as it came
     */
    public function filter($value, $group = null, $input = null)
    {
        if (!is_scalar($value) || (int) $value <= 0) {
            return '';
        }

        $filter = strtoupper((string) $this->element['filter']);
        if ($filter !== 'USER_UTC' && $filter !== 'SERVER_UTC') {
            return $value;
        }

        $moment = self::moment((string) $value, Container::identity()->current()->timezone());

        return $moment === null ? '' : $moment->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /**
     * The stored moment as the input of the browser shows it, in the time zone of the visitor (a
     * filter which is neither user_utc nor server_utc, e.g. raw, shows it as it is).
     */
    private function shown(string $value, bool $withTime, bool $withSeconds = false): string
    {
        $utc = new \DateTimeZone('UTC');
        if (strtoupper($value) === 'NOW') {
            $moment = new \DateTimeImmutable('now', $utc);
        } elseif ($value === '' || $value === self::NULL_DATE) {
            return '';
        } else {
            $moment = self::moment($value, $utc);
        }
        if ($moment === null) {
            return '';
        }

        $filter = (string) $this->element['filter'] !== '' ? strtoupper((string) $this->element['filter']) : 'USER_UTC';
        if ($filter === 'USER_UTC' || $filter === 'SERVER_UTC') {
            $moment = $moment->setTimezone(Container::identity()->current()->timezone());
        }

        return $moment->format($withTime ? ($withSeconds ? 'Y-m-d\TH:i:s' : 'Y-m-d\TH:i') : 'Y-m-d');
    }

    /** A moment read as PHP reads a date, in the time zone; null for a text which is none. */
    private static function moment(string $value, \DateTimeZone $timezone): ?\DateTimeImmutable
    {
        try {
            return new \DateTimeImmutable($value, $timezone);
        } catch (\Exception $problem) {
            return null;
        }
    }
}
