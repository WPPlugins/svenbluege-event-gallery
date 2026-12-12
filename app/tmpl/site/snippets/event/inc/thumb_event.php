<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Helper\EventCover;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\EventMeta;

defined('ABSPATH') || exit;

/**
 * The cover of an event in the image list of events, and a thumbnail which links its event:
 * an eg-tile with the link around the cover and the name, the date and the numbers of the
 * event as the caption on the scrim; the link is the whole tile, no click handler is needed.
 * No tick control: the tile stands for a folder, not a file.
 *
 * The text on the scrim is the intro text of the event as a page shows it - prepared by the
 * platform (the text filter port: on Joomla content.prepare with the context of an event) -
 * without its tags, because it stands inside the link: a plain text, printed as one. Until the
 * output contract it was printed as it came out of strip_tags(), so an entity of the text was
 * an entity of the page; it still is, and a character of markup which was left over ("5 < 6",
 * a quote) is escaped now (concepts/output-contract.md).
 *
 * The variables are $cover and $event, not $file and $folder: a template of the WordPress
 * plugin is handed variables of those names (architecture/wordpress-plugin.md).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $cover
 * @var \Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder $event
 */
$eventgallery_cover = $this->entry;
$eventgallery_event = $eventgallery_cover->getFolder();
$eventgallery_link = \Svenbluege\Component\Eventgallery\Site\Library\Helper\Route::eventLinkOf($eventgallery_event, $this);
// the date (without the weekday, as on every card), the number of images and the hits in the
// words of every list (Helper\EventMeta)
$eventgallery_meta = EventMeta::parts($eventgallery_event, $this->config, ['date', 'imageCount', 'hits'], EventMeta::DATE_WITHOUT_WEEKDAY);
// a cover without words of its own is named after its event (a thumbnail with a position after
// its place, a locked cover "Locked gallery"): the name on the scrim then only repeats the alt and
// is hidden from a screen reader, so the link says it once
$eventgallery_nameRepeatsAlt = !EventCover::isLocked($eventgallery_event, $this->config->getEventsList(), $eventgallery_cover)
    && $eventgallery_cover->repeatsAltText((string) $eventgallery_event->getDisplayName(), $this->thumbnail['position'] ?? null, $this->thumbnail['count'] ?? null);
?><div class="eg-tile event-thumbnail <?php echo esc_attr($this->cssClass ?? ''); ?>">
    <a class="eg-tile__link" href="<?php echo esc_url($eventgallery_link); ?>">
        <span class="eg-tile__media"><?php $this->coverEvent = $eventgallery_event; $this->coverFile = $eventgallery_cover; $this->show('event/inc/event_cover'); ?></span>
        <span class="eg-tile__caption">
            <span class="eg-tile__caption-title"<?php IF ($eventgallery_nameRepeatsAlt): ?> aria-hidden="true"<?php ENDIF ?>><?php echo wp_kses_post($eventgallery_event->getDisplayName()); ?></span>
            <?php IF ($eventgallery_meta !== []): ?><span class="eg-tile__caption-text"><?php $this->show('event/inc/meta', ['parts' => $eventgallery_meta]); ?></span><?php ENDIF ?>
            <?php IF($this->config->getEvent()->doShowText()):?><span class="eg-tile__caption-text"><?php echo esc_html($this->withoutTags($this->prepared($eventgallery_event->getIntroText(), 'com_eventgallery.event'))); ?></span><?php ENDIF ?>
        </span>
    </a>
</div>
