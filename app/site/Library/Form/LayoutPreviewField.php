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
 * The pictures of the layouts one select of the options offers (type layoutpreview, `set`:
 * `event`, `events` or `categories`; `field`: the name of that select). They are the control of
 * the select: a picture is a button which selects its layout, the picture of the selected layout
 * is highlighted, and the select is hidden (backend/js/LayoutPicker.js); without the script the
 * select stays. The pictures are drawn here as inline SVG in `currentColor`, so the dark mode of
 * the backend follows; the texts are the language keys of the layouts themselves, which the main
 * language file of the backend holds. It stores nothing; its label is for a screen reader only.
 * The Joomla field of the component is a shell over markup().
 * See documentation_internal/concepts/backend-overview.md, "The options".
 */
final class LayoutPreviewField extends Field
{
    protected $type = 'layoutpreview';

    /** per set: the stored value, title key, optional description key, picture */
    private const SETS = [
        'event' => [
            ['_:imagelist', 'COM_EVENTGALLERY_LAYOUT_EVENT_IMAGE_LIST_OPTION', 'COM_EVENTGALLERY_LAYOUT_EVENT_IMAGE_LIST_MESSAGE', 'imagelist'],
            ['_:tiles', 'COM_EVENTGALLERY_LAYOUT_EVENT_TILES_OPTION', 'COM_EVENTGALLERY_LAYOUT_EVENT_TILES_MESSAGE', 'masonry'],
            ['_:grid', 'COM_EVENTGALLERY_LAYOUT_EVENT_GRID_LIST_OPTION', 'COM_EVENTGALLERY_LAYOUT_EVENT_GRID_LIST_MESSAGE', 'grid'],
            ['_:square', 'COM_EVENTGALLERY_LAYOUT_EVENT_SQUARE_OPTION', 'COM_EVENTGALLERY_LAYOUT_EVENT_SQUARE_MESSAGE', 'squares'],
            ['_:ajaxpaging', 'COM_EVENTGALLERY_LAYOUT_EVENT_AJAX_LIST_OPTION', 'COM_EVENTGALLERY_LAYOUT_EVENT_AJAX_LIST_MESSAGE', 'ajax'],
            ['_:pageable', 'COM_EVENTGALLERY_LAYOUT_EVENT_DEFAULT_LIST_OPTION', 'COM_EVENTGALLERY_LAYOUT_EVENT_DEFAULT_LIST_MESSAGE', 'pageable'],
        ],
        'events' => [
            ['default', 'COM_EVENTGALLERY_OPTIONS_EVENTS_LAYOUT_DEFAULT', null, 'overlay'],
            ['tiles', 'COM_EVENTGALLERY_OPTIONS_EVENTS_LAYOUT_TILES', null, 'cards'],
            ['list', 'COM_EVENTGALLERY_OPTIONS_EVENTS_LAYOUT_SIMPLE_LIST', null, 'textcards'],
            ['imagelist', 'COM_EVENTGALLERY_OPTIONS_EVENTS_LAYOUT_IMAGELIST', null, 'imagelist'],
        ],
        'categories' => [
            ['tiles', 'COM_EVENTGALLERY_OPTIONS_CATEGORY_LAYOUT_TILES', null, 'subcategories'],
            ['textlinks', 'COM_EVENTGALLERY_OPTIONS_CATEGORY_LAYOUT_SIMPLE_LIST', null, 'chips'],
        ],
        // the modules: the layout files of a module and their keys, which the language of the module holds
        'mod_event' => [
            ['_:default', 'MOD_EVENTGALLERY_EVENT_LAYOUT_DEFAULT', null, 'thumbnails'],
            ['_:imagelist', 'MOD_EVENTGALLERY_EVENT_LAYOUT_IMAGELIST', null, 'imagelist'],
            ['_:grid', 'MOD_EVENTGALLERY_EVENT_LAYOUT_GRID', null, 'grid'],
            ['_:tiles', 'MOD_EVENTGALLERY_EVENT_LAYOUT_TILES', null, 'masonry'],
            ['_:square', 'MOD_EVENTGALLERY_EVENT_LAYOUT_SQUARE', null, 'squares'],
        ],
        'mod_latest' => [
            ['_:default', 'MOD_EVENTGALLERY_LATEST_LAYOUT_DEFAULT', null, 'thumbnails'],
            ['_:imagelist', 'MOD_EVENTGALLERY_LATEST_LAYOUT_IMAGELIST', null, 'imagelist'],
            ['_:grid', 'MOD_EVENTGALLERY_LATEST_LAYOUT_GRID', null, 'grid'],
            ['_:tiles', 'MOD_EVENTGALLERY_LATEST_LAYOUT_TILES', null, 'masonry'],
            ['_:square', 'MOD_EVENTGALLERY_LATEST_LAYOUT_SQUARE', null, 'squares'],
        ],
        'mod_events' => [
            ['_:eventsgrid', 'MOD_EVENTGALLERY_EVENTS_LAYOUT_EVENTSGRID', null, 'overlay'],
            ['_:eventstiles', 'MOD_EVENTGALLERY_EVENTS_LAYOUT_EVENTSTILES', null, 'cards'],
            ['_:eventslist', 'MOD_EVENTGALLERY_EVENTS_LAYOUT_EVENTSLIST', null, 'textcards'],
            ['_:eventsimagelist', 'MOD_EVENTGALLERY_EVENTS_LAYOUT_EVENTSIMAGELIST', null, 'imagelist'],
            ['_:default', 'MOD_EVENTGALLERY_EVENTS_LAYOUT_DEFAULT', null, 'thumbnails'],
            ['_:imagelist', 'MOD_EVENTGALLERY_EVENTS_LAYOUT_IMAGELIST', null, 'imagelist'],
            ['_:grid', 'MOD_EVENTGALLERY_EVENTS_LAYOUT_GRID', null, 'grid'],
            ['_:tiles', 'MOD_EVENTGALLERY_EVENTS_LAYOUT_TILES', null, 'masonry'],
            ['_:square', 'MOD_EVENTGALLERY_EVENTS_LAYOUT_SQUARE', null, 'squares'],
        ],
        'mod_tags_similar' => [
            ['_:default', 'MOD_EVENTGALLERY_TAGS_SIMILAR_LAYOUT_DEFAULT', null, 'links'],
            ['_:thumbnails', 'MOD_EVENTGALLERY_TAGS_SIMILAR_LAYOUT_THUMBNAILS', null, 'thumblist'],
        ],
    ];

    protected function setup(): void
    {
        $this->hiddenLabel = true;
    }

    protected function labelMarkup(): string
    {
        return '';
    }

    protected function control(): string
    {
        return self::markup((string) $this->element['set'], (string) $this->element['field']);
    }

    /**
     * The pictures of the layouts of a set: a button per layout with its value, its picture, its
     * title and its description, in a list which names the select it controls; '' for a set the
     * field does not know.
     */
    public static function markup(string $set, string $field): string
    {
        if (!isset(self::SETS[$set])) {
            return '';
        }

        $translator = Container::translator();
        $html = '<ul class="eg-layoutpreview" data-eg-layoutpreview="' . htmlspecialchars($field) . '">';
        foreach (self::SETS[$set] as [$value, $title, $description, $picture]) {
            $html .= '<li><button type="button" class="eg-layoutpreview__item" data-value="' . htmlspecialchars($value) . '" aria-pressed="false">'
                . self::svg($picture)
                . '<strong class="eg-layoutpreview__title">' . htmlspecialchars($translator->t($title)) . '</strong>';
            if ($description !== null) {
                $html .= '<span class="eg-layoutpreview__text">' . htmlspecialchars($translator->t($description)) . '</span>';
            }
            $html .= '</button></li>';
        }

        return $html . '</ul>';
    }

    /**
     * The picture of a layout as an <svg> in the colour of the text, hidden from a screen reader:
     * the name of the layout stands next to it. The tag dialog shows them too (View\Contenttag).
     */
    public static function svg(string $picture): string
    {
        return '<svg class="eg-layoutpreview__picture" viewBox="0 0 120 80" aria-hidden="true" focusable="false">'
            . self::picture($picture) . '</svg>';
    }

    /** a filled rectangle in the colour of the text */
    private static function box(float $x, float $y, float $w, float $h, float $opacity = 0.55, float $radius = 2): string
    {
        return sprintf('<rect x="%g" y="%g" width="%g" height="%g" rx="%g" fill="currentColor" opacity="%g"/>', $x, $y, $w, $h, $radius, $opacity);
    }

    /** the outline of a rectangle: a card or a button */
    private static function frame(float $x, float $y, float $w, float $h, float $radius = 2): string
    {
        return sprintf('<rect x="%g" y="%g" width="%g" height="%g" rx="%g" fill="none" stroke="currentColor" stroke-width="1" opacity=".5"/>', $x + .5, $y + .5, $w - 1, $h - 1, $radius);
    }

    /** the first image large over two rows, two beside it, a row of five below it; from $y down */
    private static function firstLarge(float $y, float $height): string
    {
        $half = ($height - 4) / 2;
        $svg = self::box(4, $y, 70, $height) . self::box(78, $y, 38, $half) . self::box(78, $y + $half + 4, 38, $half);
        $x = 4;
        foreach ([24, 26, 16, 16, 18] as $width) {
            $svg .= self::box($x, $y + $height + 4, $width, 72 - $y - $height);
            $x += $width + 4;
        }

        return $svg;
    }

    /**
     * The pictures follow what the layouts draw on the site, as the pictures of the manual show it
     * (images/frontend/event_*.png, events_*.png, categories*.png).
     */
    private static function picture(string $name): string
    {
        switch ($name) {
            case 'imagelist': // justified rows, the first image large over two rows
                return self::firstLarge(4, 48);
            case 'pageable': // the same rows below the choice of the images per page
                $svg = self::box(4, 5, 18, 3, .3);
                foreach ([84, 92, 100, 108] as $x) {
                    $svg .= self::box($x, 4, 7, 5, .35, 2.5);
                }

                return $svg . self::firstLarge(14, 40);
            case 'masonry': // columns of images of different heights
                return self::box(4, 4, 34, 24) . self::box(4, 32, 34, 20) . self::box(4, 56, 34, 20)
                    . self::box(43, 4, 34, 24) . self::box(43, 32, 34, 44)
                    . self::box(82, 4, 34, 24) . self::box(82, 32, 34, 44);
            case 'grid': // a cell per image, the image uncropped and centred in it
                $svg = '';
                foreach ([4, 33, 62, 91] as $x) {
                    $svg .= self::box($x, 4, 25, 20);
                }
                foreach ([[4, 25, 18], [37, 17, 30], [66, 17, 30], [95, 17, 30]] as [$x, $width, $height]) {
                    $svg .= self::box($x, 28 + (30 - $height) / 2, $width, $height);
                }
                foreach ([[4, 25], [37, 17], [66, 17], [95, 17]] as [$x, $width]) {
                    $svg .= self::box($x, 62, $width, 14);
                }

                return $svg;
            case 'squares':
                $svg = '';
                foreach ([4, 33, 62, 91] as $x) {
                    foreach ([10, 45] as $y) {
                        $svg .= self::box($x, $y, 25, 25);
                    }
                }

                return $svg;
            case 'ajax': // two rows of small thumbnails, the pages, the large image below
                $svg = '';
                foreach ([4, 18, 32, 46, 60, 74, 88, 102] as $x) {
                    $svg .= self::box($x, 4, 12, 12, .45) . self::box($x, 18, 12, 12, .45);
                }
                foreach ([4, 13, 22] as $i => $x) {
                    $svg .= self::box($x, 33, 6, 5, $i === 0 ? .7 : .3);
                }

                return $svg . self::box(4, 42, 112, 34);
            case 'overlay': // square pictures with the name and the date on them
                $svg = '';
                foreach ([[4, 4], [43, 4], [82, 4], [4, 42]] as [$x, $y]) {
                    $svg .= self::box($x, $y, 34, 34, .45) . self::box($x + 3, $y + 24, 16, 3, .9) . self::box($x + 3, $y + 29, 24, 2, .75);
                }

                return $svg;
            case 'cards': // cards with a picture, the date, the name and the number of images below it
                $svg = '';
                foreach ([4, 33, 62, 91] as $x) {
                    $svg .= self::frame($x, 14, 25, 40) . self::box($x, 14, 25, 18, .55, 0)
                        . self::box($x + 3, 36, 13, 2, .3) . self::box($x + 3, 41, 17, 3, .6) . self::box($x + 3, 47, 10, 2, .3);
                }

                return $svg;
            case 'subcategories': // square pictures, the name and the number centred below them
                $svg = '';
                foreach ([4, 33, 62, 91] as $x) {
                    $svg .= self::box($x, 14, 25, 25) . self::box($x + 6, 43, 13, 3, .6) . self::box($x + 8, 49, 9, 2, .3);
                }

                return $svg;
            case 'textcards': // outlined boxes with the name, the date and an arrow
                $svg = '';
                foreach ([[4, 14], [43, 14], [82, 14], [4, 36]] as [$x, $y]) {
                    $svg .= self::frame($x, $y, 34, 18) . self::box($x + 4, $y + 5, 14, 3, .6) . self::box($x + 4, $y + 11, 20, 2, .3)
                        . sprintf('<path d="M%g %gl2 2-2 2" fill="none" stroke="currentColor" stroke-width="1" opacity=".6"/>', $x + 28, $y + 5);
                }

                return $svg;
            case 'thumbnails': // small squares of one size from the left, as many as fit in a row
                $svg = '';
                foreach ([[4, 18], [26, 18], [48, 18], [70, 18], [92, 18], [4, 40], [26, 40]] as [$x, $y]) {
                    $svg .= self::box($x, $y, 18, 18);
                }

                return $svg;
            case 'hidden': // nothing in the article: an empty frame with a crossed out eye
                return '<rect x="4.5" y="4.5" width="111" height="71" rx="2" fill="none" stroke="currentColor" stroke-dasharray="4 3" opacity=".5"/>'
                    . '<path d="M42 40q18-16 36 0q-18 16-36 0z" fill="none" stroke="currentColor" stroke-width="1.5" opacity=".6"/>'
                    . '<circle cx="60" cy="40" r="4" fill="currentColor" opacity=".6"/>'
                    . '<path d="M46 54l28-28" stroke="currentColor" stroke-width="1.5" opacity=".6"/>';
            case 'links': // a list of the names as links, one below the other
                $svg = '';
                foreach ([[14, 44], [26, 36], [38, 52], [50, 30], [62, 40]] as [$y, $width]) {
                    $svg .= self::box(4, $y, $width, 3, .6);
                }

                return $svg;
            case 'thumblist': // a small picture and the name per line
                $svg = '';
                foreach ([6, 30, 54] as $y) {
                    $svg .= self::box(4, $y, 20, 20) . self::box(30, $y + 8, 40, 3, .6);
                }

                return $svg;
            case 'chips': // a button per category with its number
                $svg = '';
                $x = 4;
                foreach ([14, 11, 10, 12] as $width) {
                    $svg .= self::frame($x, 33, $width + 14, 12, 6) . self::box($x + 4, 37.5, $width - 2, 3, .6)
                        . sprintf('<circle cx="%g" cy="39" r="2.5" fill="currentColor" opacity=".25"/>', $x + $width + 7);
                    $x += $width + 16;
                }

                return $svg;
        }

        return '';
    }
}
