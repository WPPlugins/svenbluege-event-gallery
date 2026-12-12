<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route as EventgalleryRoute;

defined('ABSPATH') || exit;

/**
 * A password which opens more than one event: the list of these events as a column of
 * eg-btn links, one below the other.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder[] $this->folders the events the password opened
 */
?>

<div class="eventgallery-eventaccess eventgallery-eventaccess-choose">

    <?php IF ($this->config->getMenuItem()->doShowPageHeading()) : ?>
        <div class="eg-page-head">
            <h1 class="eg-title page-title"><?php echo esc_html($this->config->getMenuItem()->getPageHeading()); ?></h1>
        </div>
    <?php ENDIF; ?>

    <p class="eg-eventaccess-description"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTACCESS_CHOOSE_DESCRIPTION')); ?></p>

    <ul class="eg-eventaccess-matches">
        <?php foreach ($this->folders as $eventgallery_event): ?>
            <?php
            $eventgallery_link = $this->url(
                EventgalleryRoute::createEventRoute(
                    $eventgallery_event->getFolderName(),
                    $eventgallery_event->getTags(),
                    $eventgallery_event->getCategoryId()
                )
            );
            $eventgallery_name = $eventgallery_event->getDisplayName();

            if (empty($eventgallery_name)) {
                $eventgallery_name = $eventgallery_event->getFolderName();
            }
            ?>
            <li>
                <a class="eg-btn eg-btn--secondary eg-eventaccess-matches__link" href="<?php echo esc_url($eventgallery_link); ?>">
                    <?php $this->showIcon('images', 'eg-icon--sm'); ?>
                    <?php echo esc_html($eventgallery_name); ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
