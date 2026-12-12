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
 * The layout of the event page (type componentlayout, the option `event_layout`): a select over
 * the six layouts of the event page, in the order of their pictures above it (LayoutPreviewField,
 * set `event`), each with the value Joomla stores (`_:imagelist`, the layout of the component) and
 * the title of the layout.
 *
 * Joomla's control is the platform's: it lists the layouts of the folder of the view and the
 * overrides of the templates of the site, in groups. No other platform has overrides, so the
 * engine offers the layouts of the component alone. The XML names the component and the view
 * (`extension`, `view`) for Joomla; the engine has one view with layouts and reads neither.
 * See architecture/form-engine.md, "Some controls are the platform's".
 */
final class ComponentlayoutField extends ListField
{
    protected $type = 'ComponentLayout';

    /** The layouts of the event page: the stored value => the language key of its title. */
    public const LAYOUTS = [
        '_:imagelist' => 'COM_EVENTGALLERY_LAYOUT_EVENT_IMAGE_LIST_OPTION',
        '_:tiles' => 'COM_EVENTGALLERY_LAYOUT_EVENT_TILES_OPTION',
        '_:grid' => 'COM_EVENTGALLERY_LAYOUT_EVENT_GRID_LIST_OPTION',
        '_:square' => 'COM_EVENTGALLERY_LAYOUT_EVENT_SQUARE_OPTION',
        '_:ajaxpaging' => 'COM_EVENTGALLERY_LAYOUT_EVENT_AJAX_LIST_OPTION',
        '_:pageable' => 'COM_EVENTGALLERY_LAYOUT_EVENT_DEFAULT_LIST_OPTION',
    ];

    /**
     * The select of the list layout with the classes of the XML once: the XML of the options
     * names `form-select` itself, which Joomla's grouped list prints as the only class.
     */
    protected function control(): string
    {
        $classes = array_values(array_unique(array_merge(['form-select'], array_filter(explode(' ', (string) $this->class)))));
        $description = $this->translatedDescription();
        $attr = 'class="' . self::escape(implode(' ', $classes)) . '"';
        $attr .= !empty($this->size) ? ' size="' . $this->size . '"' : '';
        $attr .= $this->required ? ' required' : '';
        $attr .= !empty($description) ? ' aria-describedby="' . $this->id . '-desc"' : '';
        $attr .= $this->renderDataAttributes();

        return SelectMarkup::list($this->name, $this->id, $attr, $this->options(), $this->value);
    }

    protected function options(): array
    {
        $translator = Container::translator();
        $options = [];
        foreach (self::LAYOUTS as $value => $title) {
            $options[] = [$value, $translator->t($title), 'disable' => false, 'class' => '', 'onclick' => ''];
        }

        return $options;
    }
}
