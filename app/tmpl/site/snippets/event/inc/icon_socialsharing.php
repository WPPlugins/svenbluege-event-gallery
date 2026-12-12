<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;
/**
 * The share control of a thumbnail, a corner button of the eg-tile: shown when the access
 * policy lets the share dialog open for the image (the sharing button and the event's
 * sharing are on, and the dialog has an entry to show).
 *
 * The snippet names no platform: the article of the request is what the request port says
 * (Port\ApplicationInterface::articlePath(); on Joomla the path and the query of a page of
 * com_content).
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 */
IF ($this->access()->canOpenSharing($this->entry)->allowed):
// we do not use JRoute for this link to optimize performance
$eventgallery_currentItemid = $this->currentItemid;

if ($this->currentItemid == null) {

    $eventgallery_menuItem = \Svenbluege\Component\Eventgallery\Site\Library\Helper\Route::getMenuItemidForEvent(null, null, null, $this->entry->getFolderName(), null);
    if ($eventgallery_menuItem != null) {
        $eventgallery_currentItemid = $eventgallery_menuItem->id;
    }
}

// a page of an article hands the path of the article to the dialog, only for the option "Share
// article links"; until 7.0.0 every share link of an article carried it, with the option off too
$eventgallery_articleUrl = $this->config->getSocial()->doShareArticleLinks()
    ? Container::application()->articlePath()
    : null;
$eventgallery_overlayContentLink = $this->url(\Svenbluege\Component\Eventgallery\Site\Library\Helper\Route::createShareRoute($this->entry->getFolderName(), $this->entry->getFileName(), $eventgallery_currentItemid, $eventgallery_articleUrl));

?><button type="button" data-href="<?php echo esc_url($eventgallery_overlayContentLink) ?>" class="eg-tile__control eg-tile__control--share social-share-button social-share-button-open" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SOCIAL_SHARE')) ?>" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SOCIAL_SHARE')) ?>"><?php $this->showIcon('share'); ?></button><?php
ENDIF;
