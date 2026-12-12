<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Port\DatesInterface;
use Svenbluege\Component\Eventgallery\Site\Library\View\Attributes;

defined('ABSPATH') || exit;

/**
 * The data of an event which the frontend prints beside its name: the date, the number of
 * images and the hits, each as the options of the page show it, as escaped HTML. One place for
 * the words and the format, so the head of an event page (the eyebrow line, event/inc/header),
 * the cards of the events and the categories and the covers of the events image list say the
 * same (concepts/frontend-design.md, "Words"); dateText() hands the date as plain text to the
 * places which print it in words of their own (the text layout of the events, the caption of the
 * ajax stage, the description of the Open Graph tags). A part the options hide, or an event
 * without a date, gives an empty string; line() leaves those out.
 *
 * date(), imageCount(), hits() and line() return markup as a string, for the templates which are
 * not converted to the output contract and for overrides. A converted template asks for the
 * parts as a list (parts()) and shows the snippet event/inc/meta, which prints the same line.
 */
final class EventMeta
{
    /**
     * The format of the date in the head of an event page, with the short weekday: "Fri, 2 October
     * 2026", "Fr, 2. Oktober 2026" (the eyebrow line). Both formats are kinds of date the dates
     * port knows (Port\DatesInterface): on Joomla the language key of the format, as ever.
     */
    public const DATE_WITH_WEEKDAY = DatesInterface::DAY_WITH_WEEKDAY;

    /**
     * The format of the date of an event in a card or a list, without the weekday: "2 October
     * 2026", "2. Oktober 2026" (the cards of the grid and the tiles, the image list of the events).
     */
    public const DATE_WITHOUT_WEEKDAY = DatesInterface::DAY;

    /**
     * The middle dot between two parts of the line (line()), hidden from a screen reader, and the
     * space after it, which is not.
     */
    public const SEPARATOR = '<span class="eg-meta-sep" aria-hidden="true">&nbsp;·</span> ';

    /**
     * The date of the event as a <time> in a format of the language - the key DATE_WITH_WEEKDAY
     * for the head of an event page, DATE_WITHOUT_WEEKDAY for the cards and the lists; empty when
     * the option Show date is off or the event has no date (Joomla would print the current day
     * for an empty one).
     */
    public static function date(Folder $folder, Main $config, string $format = self::DATE_WITH_WEEKDAY): string
    {
        return self::html(self::part('date', $folder, $config, $format));
    }

    /**
     * The date of the event as plain text, not escaped, in a format of the language (without the
     * weekday unless asked for), whatever the options say: for the places which print it in words
     * of their own - the text layout of the events, the caption of the stage of the ajax layout,
     * the description a social network reads. Empty for an event without a date. Until 7.0.0 they
     * printed Joomla's DATE_FORMAT_LC1 ("Saturday, 03 October 2026").
     *
     * The platform writes the date (Container::dates()): in the language and the time zone of
     * the visitor, on Joomla in the format the language has under the key, on WordPress in the
     * date format of the site.
     */
    public static function dateText(Folder $folder, string $format = self::DATE_WITHOUT_WEEKDAY): string
    {
        if ((string) $folder->getDate() === '') {
            return '';
        }

        return Container::dates()->format((string) $folder->getDate(), $format);
    }

    /**
     * The number of images of the event as words ("37 images", "1 image"), of videos when every
     * file of the event is a video ("7 videos", Folder::hasOnlyVideos(), as the buy bar says it);
     * empty when the option Show image count is off.
     */
    public static function imageCount(Folder $folder, Main $config): string
    {
        return self::html(self::part('imageCount', $folder, $config));
    }

    /**
     * The hits of the event ("Hits: 12"); empty when the option Show hits is off.
     */
    public static function hits(Folder $folder, Main $config): string
    {
        return self::html(self::part('hits', $folder, $config));
    }

    /**
     * The parts of the line as a list, for a template which prints them itself: the snippet
     * event/inc/meta, which is the printing twin of line() - markup is never handed to a template
     * of the output contract as a string (concepts/output-contract.md). Each part is its text, not
     * escaped, and the date carries the value of its <time> as well. A part the options hide, or
     * an event without a date, is left out, as line() leaves it out; date(), imageCount() and
     * hits() are these parts as escaped HTML.
     *
     * @param string[] $names the parts in the order of the line: 'date', 'imageCount', 'hits'
     * @param string $format the format of the date, DATE_WITH_WEEKDAY or DATE_WITHOUT_WEEKDAY
     *
     * @return array<int, array{text: string, datetime?: string}>
     */
    public static function parts(Folder $folder, Main $config, array $names = ['date', 'imageCount'], string $format = self::DATE_WITH_WEEKDAY): array
    {
        $parts = [];
        foreach ($names as $name) {
            $part = self::part((string) $name, $folder, $config, $format);
            if ($part !== null && $part['text'] !== '') {
                $parts[] = $part;
            }
        }

        return $parts;
    }

    /**
     * The parts of parts() as the line, as a string: each part escaped, the date in its <time>,
     * the middle dot between two (line()). The returning twin of the snippet event/inc/meta,
     * which prints the same from the same list (OutputContractTwinsTest).
     *
     * @param array<int, array{text: string, datetime?: string}> $parts
     * @param string $timeClass the classes of the <time>, none by default
     */
    public static function render(array $parts, string $timeClass = ''): string
    {
        return self::line(array_map(static fn (array $part): string => self::html($part, $timeClass), $parts));
    }

    /**
     * The parts which are not empty, joined by a middle dot which a screen reader skips; the space
     * before the dot does not break, so a narrow card wraps after the dot and not before it. The
     * space after the dot stands outside the hidden span, so a screen reader still hears the parts
     * apart ("6 October 2026 46 images" in the name of a text card of the events, answer 82; with
     * the space inside the span it read "6 October 202646 images").
     *
     * @param string[] $parts the parts as HTML
     */
    public static function line(array $parts): string
    {
        $parts = array_values(array_filter($parts, static fn ($part) => $part !== ''));

        return implode(self::SEPARATOR, $parts);
    }

    /**
     * One part of the line, or null for a part the options hide and for the date of an event
     * which has none.
     *
     * @return array{text: string, datetime?: string}|null
     */
    private static function part(string $name, Folder $folder, Main $config, string $format = self::DATE_WITH_WEEKDAY): ?array
    {
        switch ($name) {
            case 'date':
                $text = $config->getEvent()->doShowDate() ? self::dateText($folder, $format) : '';

                return $text === '' ? null : ['text' => $text, 'datetime' => (string) $folder->getDate()];

            case 'imageCount':
                if (!$config->getEventsList()->doShowImageCount()) {
                    return null;
                }
                $key = $folder->hasOnlyVideos() ? 'COM_EVENTGALLERY_EVENT_VIDEO_COUNT' : 'COM_EVENTGALLERY_EVENT_IMAGE_COUNT';

                return ['text' => Container::translator()->plural($key, (int) $folder->getFileCount())];

            case 'hits':
                if (!$config->getEventsList()->doShowEventHits()) {
                    return null;
                }

                return ['text' => Container::translator()->t('COM_EVENTGALLERY_EVENTS_LABEL_HITS') . ' ' . (int) $folder->getHits()];
        }

        return null;
    }

    /**
     * A part as escaped HTML: what the snippet event/inc/meta prints for it, with the one escape
     * of the output contract (an entity which stands in a text already is not escaped again).
     */
    private static function html(?array $part, string $timeClass = ''): string
    {
        // a part without a text is no part: line() leaves it out, and so does the snippet
        if ($part === null || (string) ($part['text'] ?? '') === '') {
            return '';
        }
        $text = Attributes::escape($part['text']);
        if (!isset($part['datetime'])) {
            return $text;
        }

        return '<time' . ($timeClass !== '' ? ' class="' . Attributes::escape($timeClass) . '"' : '')
            . ' datetime="' . Attributes::escape($part['datetime']) . '">' . $text . '</time>';
    }
}
