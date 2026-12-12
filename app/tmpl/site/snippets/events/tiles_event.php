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
 * One event of the tiles of events: an eg-card--event in a column of the masonry
 * (EventgalleryTilesCollection.js, tiles-list.less), framed like a tile of an event with its
 * text: the cover as an eg-tile in its own aspect ratio above, then in the calm body of the
 * card the date, the name, the text and the number of images and the hits, in the order of 6.x
 * (Helper\EventMeta names the data, event/inc/meta prints it; the name is the snippet
 * events/inc/card_heading, the text the intro text as the platform prepares it - on Joomla
 * content.prepare with the context of the events). The whole card is the link by its markup
 * (the stretched link of the title, the cover as a link), see events/default_event.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */

$eventgallery_link = \Svenbluege\Component\Eventgallery\Site\Library\Helper\Route::eventLinkOf($this->entry, $this);
// the date stands above the name, the number of images and the hits below the text: two lines
$eventgallery_date = EventMeta::parts($this->entry, $this->config, ['date'], EventMeta::DATE_WITHOUT_WEEKDAY);
$eventgallery_meta = EventMeta::parts($this->entry, $this->config, ['imageCount', 'hits']);
?>

<div class="eventgallery-tile">
    <article class="eg-card eg-card--event wrapper">
        <div class="event-thumbnails">
            <div class="eg-tile event-thumbnail">
                <a class="eg-tile__link" href="<?php echo esc_url($eventgallery_link); ?>" tabindex="-1" aria-hidden="true">
                    <span class="eg-tile__media"><?php $this->coverEvent = $this->entry; $this->coverFile = $this->entry->getFiles(0, 1, 1)[0] ?? null; $this->show('event/inc/event_cover'); ?></span>
                </a>
            </div>
        </div>
        <div class="eg-card__event-body">
            <?php IF ($eventgallery_date !== []): ?><p class="eg-card__event-date"><?php $this->show('event/inc/meta', ['parts' => $eventgallery_date]); ?></p><?php ENDIF ?>
            <?php /* the empty line below is the line break behind the heading: PHP takes the one behind a closing tag */ $this->show('events/inc/card_heading', ['link' => $eventgallery_link, 'text' => $this->entry->getDisplayName()]); ?>

            <?php IF($this->config->getEvent()->doShowText()):?><div class="eg-card__event-text"><?php echo wp_kses_post($this->prepared($this->entry->getIntroText(), 'com_eventgallery.events')); ?></div><?php ENDIF ?>
            <?php IF ($eventgallery_meta !== []): ?><p class="eg-card__event-meta"><?php $this->show('event/inc/meta', ['parts' => $eventgallery_meta]); ?></p><?php ENDIF ?>
        </div>
    </article>
</div>
