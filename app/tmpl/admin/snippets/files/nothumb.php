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
 * The placeholder of a thumbnail which is not there (yet): "No thumbnail yet" with a crossed-out
 * frame. The image list shows it for a row without a thumbnail and keeps it in a <template>, which
 * media/backend/js/FileList.js puts in place of a thumbnail which does not load. The file ends
 * inside PHP, so nothing follows the placeholder. See
 * documentation_internal/concepts/image-screens.md, "The rows".
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */
?>
<span class="eg-files-nothumb" data-eg-file-nothumb><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 5l18 14"></path></svg><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_NO_THUMBNAIL')); ?></span><?php
