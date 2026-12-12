<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Helper\EventMeta;

defined('ABSPATH') || exit;

/**
 * The head of an event page: the eyebrow line - the date and the number of images in small
 * capitals, joined by a middle dot ("Fr, 2. Oktober 2026 · 37 Bilder"; the date a <time>, each
 * part as the options Show date and Show image count say, no line without both) - above the
 * name of the event (the heading the option "Event Headline" says), then the text and, directly
 * above the images, the toolbar of the paging (event/inc/paging_top: which images the page shows
 * and the page sizes; until the maintainer's answer 51 a page size select between the name and
 * the text). Until 7.0.0 the date was an h4 above the name; WP3 made it a line of small text
 * below it, the maintainer's design feedback the eyebrow line (WPA). What a crawler
 * reads about the cover stands in the head of the page (Helper\OpenGraph). Every event layout
 * prints this through event/body; the information block of the ajax layout prints it without
 * the paging ($this->headerPaging = false), because that layout loads every image at once; the
 * single image page and the page a shared link opens print the eyebrow line and the name only
 * ($this->headerText = false). Until 7.0.0 five snippets carried a copy of this.
 *
 * The line and the name are snippets of their own, because their markup is none of this
 * template's values (concepts/output-contract.md): event/inc/meta prints the parts
 * Helper\EventMeta::parts() names, event/inc/heading the name in its heading. The text of the
 * event is the text as a page shows it, which the platform prepares (the text filter port: on
 * Joomla the content plugins run over it, content.prepare with the context of an event), and
 * is printed as the text of an editor.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var bool|null $this->headerPaging false leaves the toolbar of the paging out
 * @var bool|null $this->headerText false leaves the text of the event out
 */
$eventgallery_eyebrow = EventMeta::parts($this->folder, $this->config, ['date', 'imageCount']);
?>
<div class="eg-event-head">
<?php IF ($eventgallery_eyebrow !== []): ?>
    <p class="eg-eyebrow"><?php $this->show('event/inc/meta', ['parts' => $eventgallery_eyebrow]); ?></p>
<?php ENDIF ?>
    <?php $this->show('event/inc/heading', ['text' => $this->folder->getDisplayName(), 'class' => 'displayname']); ?>
</div>

<?php IF ($this->headerText ?? true): ?>
<div class="text">
    <?php echo wp_kses_post($this->prepared($this->folder->getText(), 'com_eventgallery.event')); ?>
</div>
<?php ENDIF ?>

<?php IF ($this->headerPaging ?? true) { $this->show('event/inc/paging_top'); } ?>
