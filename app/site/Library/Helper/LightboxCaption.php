<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Event;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\View\Attributes;

defined('ABSPATH') || exit;

/**
 * Builds every value of data-title and data-description. The lightbox scripts decode such a value
 * with decodeURIComponent() and write the result with innerHTML, so the result is markup: a
 * name is escaped here, and the whole value is encoded, so a "%" in a name cannot stop the
 * decoding (concepts/output-contract.md, "A string of markup a class builds"). A test holds
 * every producer to this class.
 */
final class LightboxCaption
{
    /** A text, for example the name of a format: shown as the page shows it with text(). */
    public static function text(mixed $text): string
    {
        return rawurlencode(Attributes::escape($text));
    }

    /**
     * A title in bold over a text, both plain, for example the title and the alt text of an
     * image in an article; one of them may be ''.
     */
    public static function titled(string $title, string $text): string
    {
        $title = Attributes::escape($title);
        $text = Attributes::escape($text);

        return rawurlencode($title !== '' && $text !== '' ? "<strong>$title</strong><br>$text" : $title . $text);
    }

    /** The words about an image (title, caption, EXIF, file name) as the options of the event ask. */
    public static function imageWords(File $file, Event $event): string
    {
        return rawurlencode(self::words($file, $event));
    }

    /**
     * The caption of the big image of the ajax layout: the date, the name of the event, the
     * position and the words about the image.
     *
     * @param string $date plain text, '' for none
     * @param string $position plain text, for example "Image 1 of 3"
     */
    public static function stage(string $date, string $eventName, string $position, File $file, Event $event): string
    {
        return rawurlencode(
            ($date !== '' ? Attributes::escape($date) . ' - ' : '')
            . Container::textFilter()->richText($eventName)
            . '<br> ' . Attributes::escape($position)
            . '<br />' . self::words($file, $event)
        );
    }

    private static function words(File $file, Event $event): string
    {
        return $file->getLightBoxTitle($event->doShowImageFilename(), $event->doShowExif(), $event->doShowImageTitle(), $event->doShowImageCaption());
    }
}
