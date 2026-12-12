<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventFormData;
use Svenbluege\Component\Eventgallery\Site\Library\FolderType;

defined('ABSPATH') || exit;

/**
 * The tab "Image order" of the event form: what it is for, the note for Flickr - whose events
 * cannot be put in order by hand -, shown while Flickr is the source (EventForm.js), and the fields
 * Sort by, Direction and Shuffle Images. The content of a tab of showTabs().
 *
 *   'sorting' => ['label' => '...', 'snippet' => 'event/tab_sorting', 'values' => ['form' => $form, 'source' => $source]],
 *
 * See documentation_internal/concepts/event-form.md, "The tabs below the cards".
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

?>
            <p class="eg-form-hint eg-form-tabs__intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_OPTIONS_SORTINGS_DESC')); ?></p>
            <p class="eg-form-status eg-form-status--info" data-eg-source-only="<?php echo esc_attr(FolderType::FLICKR); ?>" data-eg-flickr-order-note<?php if (EventFormData::canOrderByHand((int)$values['source'])): ?> hidden<?php endif; ?>>
                <span class="icon-info-circle" aria-hidden="true"></span>
                <span><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_SORT_FLICKR_NOTE')); ?></span>
            </p>
            <?php $this->showFieldset($values['form'], 'sorting');
