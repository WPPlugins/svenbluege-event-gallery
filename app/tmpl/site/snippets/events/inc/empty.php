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
 * The empty state of a list of events: an eg-empty with the images icon and a sentence,
 * and the way out when the caller names one (a category below the root: the link to its
 * parent). The events page prints it when the list has no event, the categories page when
 * the category has neither events nor subcategories with a cover. Until 7.0.0 an empty
 * category showed its title and nothing else.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var string|null $this->emptyBackLink the plain address of the way out (not escaped: the
 *                                       snippet escapes it), none for no link
 * @var string|null $this->emptyBackTitle the name of what the link leads to
 */
?>
<div class="eg-empty eventgallery-events-empty">
    <?php $this->showIcon('images', 'eg-icon--xl eg-empty__icon'); ?>
    <p class="eg-empty__text"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_EMPTY')); ?></p>
    <?php IF (!empty($this->emptyBackLink)): ?>
        <a class="eg-btn eg-btn--secondary eg-empty__action" href="<?php echo esc_url($this->emptyBackLink); ?>"><?php $this->showIcon('arrow-left', 'eg-icon--rtl-flip'); ?> <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_EMPTY_BACK', $this->emptyBackTitle ?? '')); ?></a>
    <?php ENDIF ?>
</div>
