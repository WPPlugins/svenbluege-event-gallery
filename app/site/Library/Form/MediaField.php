<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * An image chosen from the media of the site (type media): the one control of the engine which
 * is not Joomla's bytes. Joomla prints its web component joomla-field-media with the addresses
 * and the settings of its media manager, which no other platform has; the engine prints the
 * inner markup of Joomla's layout - the preview, the text input with the stored value, the
 * buttons Select and Clear with Joomla's keys - in a div.field-media-wrapper whose
 * data-eg-media-* attributes (the size of the preview, the folder of the XML) tell the host of
 * the platform how to attach its own picker. The picker stores what Paths::mediaFile() reads;
 * the preview shows the address Paths::mediaImage() gives the stored value.
 *
 * The stored value, the address of the preview and the texts are escaped; a disabled field has
 * no buttons, as in Joomla's layout. The parity test compares every other property of a media
 * field with Joomla's (architecture/form-engine.md).
 */
final class MediaField extends Field
{
    protected $type = 'Media';

    /** @var bool whether the preview is shown: not for preview="no", "false" or "none" */
    private $showPreview = true;

    /** @var int */
    private $previewWidth = 200;

    /** @var int */
    private $previewHeight = 200;

    /** @var string the folder below the media the picker opens */
    private $directory = '';

    protected function setup(): void
    {
        $this->showPreview = !in_array((string) $this->element['preview'], ['no', 'false', 'none'], true);
        $this->previewWidth = isset($this->element['preview_width']) ? (int) (string) $this->element['preview_width'] : 200;
        $this->previewHeight = isset($this->element['preview_height']) ? (int) (string) $this->element['preview_height'] : 200;
        $this->directory = (string) $this->element['directory'];
    }

    protected function control(): string
    {
        $translator = Container::translator();
        $value = is_scalar($this->value) ? (string) $this->value : '';

        $attributes = !empty($this->class) ? ' class="form-control field-media-input ' . $this->class . '"' : ' class="form-control field-media-input"';
        $attributes .= !empty($this->size) ? ' size="' . $this->size . '"' : '';
        $attributes .= $this->renderDataAttributes();
        $attributes .= !empty($this->onchange) ? ' onchange="' . $this->onchange . '"' : '';

        $html = '<div class="field-media-wrapper"'
            . ' data-eg-media-preview-width="' . $this->previewWidth . '"'
            . ' data-eg-media-preview-height="' . $this->previewHeight . '"'
            . ' data-eg-media-directory="' . self::escape($this->directory, ENT_QUOTES) . '">' . "\n";

        if ($this->showPreview) {
            $src = $value !== '' ? (string) Container::paths()->mediaImage($value)['url'] : '';
            $html .= "    <div class=\"field-media-preview\">\n"
                . '        <div class="preview_empty"' . ($src !== '' ? ' hidden' : '') . '>'
                . self::escape($translator->t('JLIB_FORM_MEDIA_PREVIEW_EMPTY')) . "</div>\n"
                . '        <div class="preview_img"><img class="media-preview"'
                . ($src !== '' ? ' src="' . self::escape($src, ENT_QUOTES) . '"' : ' hidden')
                . ' alt="' . self::escape($translator->t('JLIB_FORM_MEDIA_PREVIEW_ALT'), ENT_QUOTES) . "\"></div>\n"
                . "    </div>\n";
        }

        $html .= "    <div class=\"input-group\">\n"
            . '        <input type="text" name="' . $this->name . '" id="' . $this->id . '" value="' . self::escape($value, ENT_QUOTES) . '"' . $attributes . ">\n";
        if (!$this->disabled) {
            $html .= '        <button type="button" class="btn btn-success button-select">' . self::escape($translator->t('JLIB_FORM_BUTTON_SELECT')) . "</button>\n"
                . '        <button type="button" class="btn btn-danger button-clear"><span class="icon-times" aria-hidden="true"></span>'
                . '<span class="visually-hidden">' . self::escape($translator->t('JLIB_FORM_BUTTON_CLEAR')) . "</span></button>\n";
        }

        return $html . "    </div>\n</div>\n";
    }
}
