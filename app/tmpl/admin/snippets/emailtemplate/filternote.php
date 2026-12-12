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
 * The line below the content of the form of an email template on the text filter of the
 * platform, which changes what a user group may store: on Joomla the text filter of the global
 * configuration, on WordPress the capability unfiltered_html. The view names the key ('key').
 * See documentation_internal/concepts/mails.md, "The back end".
 *
 * The line has no white space around it: the page printed it as a string of the template, so the
 * page is the same bytes (EmailTemplateScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */
?>
<p class="eg-form-hint" data-eg-emailtemplate-filter><?php echo esc_html($this->t((string)($values['key'] ?? ''))); ?></p><?php
