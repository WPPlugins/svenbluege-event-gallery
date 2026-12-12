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
 * One event of the grid of events: an eg-card--event with its data on the cover
 * (eg-card--cover): the cover as an eg-tile, and over its lower part, on the gradient of
 * --eg-scrim-cover, the name, then the date, the number of images and the hits in one line
 * (Helper\EventMeta) and the text of the event - always visible, as the band of 6.x was (WP1 had
 * put the data below the cover; the maintainer's design feedback brought it back). The whole
 * card is the link: the link of the title is stretched over the card (components/card.less)
 * and the cover is a link of its own, so a modified click opens the event in a new tab like
 * on every link (until 7.0.0 a click handler, data-eg-link, sent the browser there and lost
 * the modifier). .item-container is the hook of the breakpoint editor and the slider.
 *
 * The name stands in the snippet events/inc/card_heading (its heading is one level below the
 * title of the page or the module, and a tag whose name is a value is no markup of a template),
 * the line of the data in event/inc/meta (concepts/output-contract.md). The text of the event is
 * the intro text as a page shows it, which the platform prepares (the text filter port: on
 * Joomla the content plugins run over it, content.prepare with the context of an event).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder $entry
 */
$eventgallery_entry = $this->entry;
$eventgallery_link = \Svenbluege\Component\Eventgallery\Site\Library\Helper\Route::eventLinkOf($eventgallery_entry, $this);
$eventgallery_meta = EventMeta::parts($eventgallery_entry, $this->config, ['date', 'imageCount', 'hits'], EventMeta::DATE_WITHOUT_WEEKDAY);
?>
<div class="item-container">
    <article class="eg-card eg-card--event eg-card--cover">
        <div class="event-thumbnails">
            <div class="eg-tile event-thumbnail">
                <a class="eg-tile__link" href="<?php echo esc_url($eventgallery_link); ?>" tabindex="-1" aria-hidden="true">
                    <span class="eg-tile__media"><?php $this->coverEvent = $eventgallery_entry; $this->coverFile = $eventgallery_entry->getFiles(0, 1, 1)[0] ?? null; $this->show('event/inc/event_cover'); ?></span>
                </a>
            </div>
        </div>
        <div class="eg-card__event-body">
            <?php /* the empty line below is the line break behind the heading: PHP takes the one behind a closing tag */ $this->show('events/inc/card_heading', ['link' => $eventgallery_link, 'text' => $eventgallery_entry->getDisplayName()]); ?>

            <?php IF ($eventgallery_meta !== []): ?><p class="eg-card__event-meta"><?php $this->show('event/inc/meta', ['parts' => $eventgallery_meta]); ?></p><?php ENDIF ?>
            <?php IF($this->config->getEvent()->doShowText()):?><div class="eg-card__event-text"><?php echo wp_kses_post($this->prepared($eventgallery_entry->getIntroText(), 'com_eventgallery.event')); ?></div><?php ENDIF ?>
        </div>
    </article>
</div>
