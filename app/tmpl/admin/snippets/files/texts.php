<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The texts cell of a row of the image list (tmpl/files/default.php): the title - or the file name -
 * as the link to the image form, the file name, the date taken, the size of the image, the caption and the badges Video,
 * Main image, Not in the image list and Own set. The answer of the inline editor after a save
 * (tmpl/file/content_modal.php) shows the same, and media/backend/js/FileList.js puts it into the
 * row. See documentation_internal/concepts/image-screens.md.
 *
 *   $this->show('files/texts', [
 *       'row'     => $row,     // File\FileListData::row()
 *       'canEdit' => true,     // the images can be edited here: the title links the image form
 *   ]);
 *
 * The date taken is the time of the camera, shown as it is (Port\DatesInterface::formatAsItIs()).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_row = $values['row'];
// the images of a source which Event Gallery does not edit (Flickr) have no image form to open
$eventgallery_canEdit = (bool)($values['canEdit'] ?? true);
$eventgallery_editLink = $this->url('index.php?option=com_eventgallery&task=file.edit&id=' . (int)$eventgallery_row['id']);

?>
<?php if ($eventgallery_canEdit): ?>
    <a class="eg-list-name__link" href="<?php echo esc_url($eventgallery_editLink); ?>" data-eg-file-title><?php echo esc_html($eventgallery_row['name']); ?></a>
<?php else: ?>
    <span class="eg-list-name__link" data-eg-file-title><?php echo esc_html($eventgallery_row['name']); ?></span>
<?php endif; ?>
<?php if ($eventgallery_row['title'] !== ''): ?>
    <code class="eg-files-file" data-eg-file-name><?php echo esc_html($eventgallery_row['file']); ?></code>
<?php endif; ?>
<?php if ($eventgallery_row['taken'] !== null):
    // the camera's own time: no time zone, shown as it was taken
    $eventgallery_taken = Container::dates()->formatAsItIs($eventgallery_row['taken']->format('Y-m-d H:i:s'), 'DATE_FORMAT_LC5'); ?>
    <span class="eg-list-muted" data-eg-file-taken><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_TAKEN', $eventgallery_taken)); ?></span>
<?php endif; ?>
<?php if (($eventgallery_row['size'] ?? null) !== null): ?>
    <span class="eg-list-muted" data-eg-file-size><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_SIZE', (int)$eventgallery_row['size']['width'], (int)$eventgallery_row['size']['height'])); ?></span>
<?php endif; ?>
<?php if ($eventgallery_row['caption'] !== ''): ?>
    <span class="eg-files-caption"><?php echo esc_html($eventgallery_row['caption']); ?></span>
<?php endif; ?>
<?php if ($eventgallery_row['main'] || !$eventgallery_row['inList'] || $eventgallery_row['ownSet'] !== null || $eventgallery_row['video']): ?>
    <span class="eg-list-badges">
        <?php if ($eventgallery_row['video']): ?>
            <span class="badge bg-secondary" data-eg-badge="video"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_BADGE_VIDEO')); ?></span>
        <?php endif; ?>
        <?php if ($eventgallery_row['main']): ?>
            <span class="badge bg-secondary" data-eg-badge="main"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_BADGE_MAIN')); ?></span>
        <?php endif; ?>
        <?php if (!$eventgallery_row['inList']): ?>
            <span class="badge bg-secondary" data-eg-badge="not-in-list"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_BADGE_NOT_IN_LIST')); ?></span>
        <?php endif; ?>
        <?php if ($eventgallery_row['ownSet'] !== null): ?>
            <span class="<?php echo esc_attr('badge ' . ($eventgallery_row['ownSet']['published'] ? 'bg-secondary' : 'eg-badge-warning')); ?>" data-eg-badge="own-set">
                <?php echo esc_html($this->t($eventgallery_row['ownSet']['published'] ? 'COM_EVENTGALLERY_FILES_BADGE_OWN_SET' : 'COM_EVENTGALLERY_FILES_BADGE_OWN_SET_UNPUBLISHED', $eventgallery_row['ownSet']['name'])); ?>
            </span>
        <?php endif; ?>
    </span>
<?php endif; ?>
