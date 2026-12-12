<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
use Svenbluege\Component\Eventgallery\Site\Library\Helper\EventMeta;

defined('ABSPATH') || exit;

/**
 * The text layout of the events: every event a text card in a grid (events.less, "the text
 * layout of events": the frame of the event tiles, columns by the width of the container - one on
 * a phone and in a narrow module such as the sidebar's, up to four on a wide page -, the
 * maintainer's answer 82). The card is one link, a.eg-event-row: the
 * name first, below it the data line of the cards (the parts Helper\EventMeta names, printed by
 * event/inc/meta: the date without the weekday as a <time class="date">, the number of images and
 * the hits, each as its option says), a
 * chevron at the end; the stylesheet stretches the link over the card. The text of the event
 * (option Show event text) stands below the link, outside it, prepared by the platform as on the
 * grid cards (events/default_event), so it is no part of the name of the link. Until answer 82
 * one row per event a hairline apart with the date above the name; until 7.0.0 the date and the
 * name ran together in one underlined line of 17 px, the date in Joomla's long format.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
?>



<div class="eventgallery-events"<?php IF (($this->rendermode ?? '') !== 'module'): ?> id="events"<?php ENDIF ?>>
    <div>
        <ul class="events">
        <?php foreach($this->entries as $eventgallery_entry) :?>
            <?php
            $this->entry = $eventgallery_entry;
            $eventgallery_link = \Svenbluege\Component\Eventgallery\Site\Library\Helper\Route::eventLinkOf($eventgallery_entry, $this);
            $eventgallery_meta = EventMeta::parts($eventgallery_entry, $this->config, ['date', 'imageCount', 'hits'], EventMeta::DATE_WITHOUT_WEEKDAY);
            // the intro text as a page shows it: the platform prepares it (the text filter port; on
            // Joomla content.prepare with the context of the events)
            $eventgallery_text = $this->config->getEvent()->doShowText()
                ? trim($this->prepared($eventgallery_entry->getIntroText(), 'com_eventgallery.events'))
                : '';
            ?>
            <li class="event">
                <a class="eg-event-row" href="<?php echo esc_url($eventgallery_link); ?>">
                    <span class="eg-event-row__body">
                        <span class="displayname"><?php echo wp_kses_post($eventgallery_entry->getDisplayName()); ?></span>
                        <?php IF ($eventgallery_meta !== []): ?><span class="eg-event-row__meta"><?php $this->show('event/inc/meta', ['parts' => $eventgallery_meta, 'timeClass' => 'date']); ?></span><?php ENDIF ?>
                    </span>
                    <?php $this->showIcon('chevron-right', 'eg-icon--sm eg-icon--rtl-flip eg-event-row__go'); ?>
                </a>
                <?php IF ($eventgallery_text !== ''): ?><div class="eg-event-row__text"><?php echo wp_kses_post($eventgallery_text); ?></div><?php ENDIF ?>
            </li>
        <?php ENDFOREACH; ?>
        </ul>
    </div>

    <?php $this->show('events/inc/paging_bottom'); ?>
</div>
