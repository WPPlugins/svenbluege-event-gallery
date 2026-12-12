<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The number of formats of a saved group in the header of "Formats in this group" on the group
 * page. See documentation_internal/concepts/format-screens.md, "The format group page".
 *
 * No white space around the line: the page printed it as a string of the template, so the page is
 * the same bytes (FormatScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetypegroup\HtmlView $this
 */
?>
<p data-eg-group-count><?php echo esc_html($this->plural('COM_EVENTGALLERY_IMAGETYPEGROUP_FORMATS_COUNT', count($this->formats))); ?></p><?php
