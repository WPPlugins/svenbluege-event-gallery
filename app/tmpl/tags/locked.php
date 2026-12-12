<?php
/**
 * @package     Sven.Bluege
 * @subpackage  plg_content_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;

defined('ABSPATH') || exit;

/**
 * The locked placeholder of a content tag whose event is protected - by a password or for some
 * user groups (ImageAccess::canShowInArticle()) -, in place of the images of an event tag in every
 * mode which shows them and of the image of an image tag in every mode: the lock, "Protected
 * gallery" and a sentence, all one link to the page of the event, where a visitor enters the
 * password or signs in. It is the same for every visitor - also for one who unlocked the event
 * or is in its groups -, so Joomla's caches may keep the article (the maintainer's answer 67), and
 * it names nothing of the event: the page of the event decides what a visitor sees. A link, so it
 * stays in the paragraph or the line of text of its tag (content-plugin.less, eg-plg-locked).
 *
 * A platform which has no page of an event yet ($this->offers('eventpage'): the WordPress plugin
 * before its event pages) prints the placeholder without the link and without the sentence
 * which asks to open the gallery - the lock and "Protected gallery" as a line of text. There
 * is nothing a visitor could open, and a link would lead nowhere.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\ContentTag\TagContext $this the view context of the tag
 * @var \Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder $folder the event
 */
$eventgallery_linked = $this->offers('eventpage');
?>
<?php IF ($eventgallery_linked): ?><a class="eg-plg-locked" href="<?php echo esc_url($this->url(Route::createEventRoute($folder->getFolderName(), $folder->getTags(), $folder->getCategoryId()))); ?>"><?php ELSE: ?><span class="eg-plg-locked"><?php ENDIF ?><?php $this->showIcon('lock', 'eg-icon--lg eg-plg-locked__icon'); ?><span class="eg-plg-locked__text"><span class="eg-plg-locked__title"><?php echo esc_html($this->t('COM_EVENTGALLERY_CONTENT_TAG_LOCKED_TITLE')); ?></span><?php IF ($eventgallery_linked): ?> <span class="eg-plg-locked__note"><?php echo esc_html($this->t('COM_EVENTGALLERY_CONTENT_TAG_LOCKED_TEXT')); ?></span><?php ENDIF ?></span><?php IF ($eventgallery_linked): ?></a><?php ELSE: ?></span><?php ENDIF ?>
