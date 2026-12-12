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
 * One group of links as a card. The group comes from Library\Overview\OverviewGroups with the
 * items the platform offers; an internal address is turned into a URL of the platform here. A
 * description names its emphasized words where the sentence has its placeholders
 * (overview/sentence).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $this->group the group, set by eventgallery/default.php
 * @var string $this->eventsPreviewUrl the list of the events on the site; '' on a platform with no page which
 *                                       lists the events (WordPress), which gets no link to a preview
 * @var array{state: string, id: ?int} $this->contentPlugin the content plugin of the articles
 */

$eventgallery_group = $this->group;

?>

<div class="card h-100">
    <h2 class="card-header">
        <span class="<?php echo esc_attr($eventgallery_group['icon']); ?>" aria-hidden="true"></span>
        <?php echo esc_html($this->t($eventgallery_group['title'])); ?>
    </h2>
    <ul class="list-group list-group-flush">
        <?php foreach ($eventgallery_group['items'] as $eventgallery_item):
            $eventgallery_emphasis = [];
            foreach ($eventgallery_item['emphasis'] ?? [] as $eventgallery_number => $eventgallery_key) {
                $eventgallery_emphasis[$eventgallery_number + 1] = ['kind' => 'em', 'text' => $this->t($eventgallery_key)];
            } ?>
            <li class="list-group-item">
                <a class="fw-bold" href="<?php echo esc_url($eventgallery_item['external'] ? $eventgallery_item['url'] : $this->url($eventgallery_item['url'])); ?>"
                    <?php if ($eventgallery_item['external']): ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>>
                    <?php echo esc_html($this->t($eventgallery_item['label'])); ?>
                    <?php // Atum puts the icon in front of a link which opens a new window ?>
                    <?php if ($eventgallery_item['external']): ?>
                        <span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_OVERVIEW_OPENS_IN_NEW_WINDOW')); ?></span>
                    <?php endif; ?>
                </a>
                <?php if ($eventgallery_item['extended'] && $this->showExtendedOffer && $this->offers('extended offer')): ?>
                    <span class="badge bg-success" title="<?php echo esc_attr($this->t($eventgallery_item['badgeTitle'])); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_EXTENDED_BADGE')); ?></span>
                <?php endif; ?>
                <div class="small text-muted"><?php $this->show('overview/sentence', ['sentence' => $this->t($eventgallery_item['description']), 'parts' => $eventgallery_emphasis]); ?></div>

                <?php if ($eventgallery_item['id'] === 'events' && ($this->eventsPreviewUrl !== '' || $this->offers('guided tour'))): ?>
                    <div class="small mt-1">
<?php if ($this->eventsPreviewUrl !== ''): ?>
                        <a href="<?php echo esc_url($this->eventsPreviewUrl); ?>"
                            target="_blank" rel="noopener noreferrer"><?php echo esc_html($this->t('COM_EVENTGALLERY_SUBMENU_EVENTS_PREVIEW')); ?></a>
<?php endif; ?>
<?php if ($this->offers('guided tour')): ?>
<?php if ($this->eventsPreviewUrl !== ''): ?>
                        &middot;
<?php endif; ?>
                        <button class="btn btn-link btn-sm p-0 align-baseline button-start-guidedtour" type="button"
                            data-gt-uid="com_eventgallery-create_event"><?php echo esc_html($this->t('COM_EVENTGALLERY_GUIDEDTOURS_NEW_EVENT_STARTBUTTON_LABEL')); ?></button>
<?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php // where the plugin is installed, the way to use it; the free version only gets the badge ?>
                <?php if ($eventgallery_item['id'] === 'articles' && $this->offers('articles') && $this->contentPlugin['state'] === 'enabled'): ?>
                    <div class="small mt-1">
                        <a href="<?php echo esc_url($this->url('index.php?option=com_content&task=article.add', false)); ?>"
                            data-eg-overview-articles="new"><?php echo esc_html($this->t('COM_EVENTGALLERY_OVERVIEW_ARTICLES_NEW')); ?></a>
                    </div>
                <?php elseif ($eventgallery_item['id'] === 'articles' && $this->offers('articles') && $this->contentPlugin['state'] === 'disabled'): ?>
                    <div class="small mt-1 text-warning-emphasis">
                        <span class="icon-warning" aria-hidden="true"></span>
                        <?php $this->show('overview/sentence', ['sentence' => $this->t('COM_EVENTGALLERY_OVERVIEW_ARTICLES_OFF'), 'parts' => [1 => ['kind' => 'em', 'text' => $this->t('COM_EVENTGALLERY_OVERVIEW_ARTICLES_PLUGIN')]]]); ?>
                        <a href="<?php echo esc_url($this->url('index.php?option=com_plugins&task=plugin.edit&extension_id=' . (int)$this->contentPlugin['id'], false)); ?>"
                            data-eg-overview-articles="plugin"><?php echo esc_html($this->t('COM_EVENTGALLERY_OVERVIEW_ARTICLES_ENABLE')); ?></a>
                    </div>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
