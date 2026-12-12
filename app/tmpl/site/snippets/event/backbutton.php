<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The link back from an event page to the page of the list it was opened from (the option
 * "Show back button"): a quiet eg-btn with the arrow, 44 px high, which leads to the page
 * of the list the event stands on.
 *
 * The page hands the address over ($this->backLink, plain; '' when the event was not opened
 * from a list): where the list is and on which of its pages the event stands is a question
 * about the placement of the page and the list of the events, which the page answers
 * (Library\Page\EventPage; on Joomla with the list of the events model, which is cached with
 * the page). Until the output contract this snippet ran the model itself.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */

if ( !$this->config->getEventsList()->doUseBackButton()) {
    return;
}

$eventgallery_link = (string) ($this->backLink ?? '');

?>
<?php IF ($eventgallery_link !== '') : ?>
    <a class="eg-btn eg-btn--quiet eventgallery-back-button" href="<?php echo esc_url($eventgallery_link); ?>"><?php $this->showIcon('arrow-left', 'eg-icon--rtl-flip'); ?> <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_BACK_BUTTON_LABEL'))?></a>
<?php ENDIF ?>


