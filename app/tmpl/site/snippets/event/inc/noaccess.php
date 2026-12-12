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
 * The page of a logged-in user outside the user groups of an event, on the event page and
 * on the single image page (their layouts "noaccess"): an empty state with the lock, a
 * heading, the sentence of 6.5.0, the way back - the page of the menu item, or the home page
 * when the menu item is the event itself - and the way to sign in with another account. It
 * names nothing of the event. Until 7.0.0 the page was a bare sentence without a heading and
 * a way out (SI-7). The page says the links (Library\Page\AccessGate).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var string $this->noAccessBackLink the way back, the plain address (the snippet escapes it)
 * @var bool $this->noAccessBackHome whether the way back leads to the home page
 * @var string $this->noAccessLoginLink the login page of Joomla with a return to this page, the plain address
 */
?>
<div class="eg-empty eg-noaccess">
    <?php $this->showIcon('lock', 'eg-icon--xl eg-empty__icon'); ?>
    <h1 class="eg-empty__title"><?php echo esc_html($this->t('COM_EVENTGALLERY_NOACCESS_TITLE')); ?></h1>
    <p class="eg-empty__text"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_NOACCESS')); ?></p>
    <div class="eg-empty__actions">
        <a class="eg-btn eg-btn--primary" href="<?php echo esc_url($this->noAccessBackLink ?? ''); ?>"><?php $this->showIcon('arrow-left', 'eg-icon--rtl-flip'); ?> <?php echo esc_html($this->t(!empty($this->noAccessBackHome) ? 'COM_EVENTGALLERY_NOACCESS_HOME' : 'COM_EVENTGALLERY_NOACCESS_BACK')); ?></a>
        <a class="eg-btn eg-btn--secondary" href="<?php echo esc_url($this->noAccessLoginLink ?? ''); ?>"><?php $this->showIcon('user'); ?> <?php echo esc_html($this->t('COM_EVENTGALLERY_NOACCESS_OTHER_ACCOUNT')); ?></a>
    </div>
</div>
