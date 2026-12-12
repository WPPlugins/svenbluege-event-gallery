<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The image at the top of the card Details of the image form: its thumbnail as the link to the
 * larger view (the lightbox of the backend), the file name and the event as the link to its image
 * list - or its words where the platform has no image list - and, when the image has them, its size and
 * its EXIF data (camera, focal length, aperture, exposure time, ISO speed).
 *
 *   'before' => ['file/preview', [
 *       'row'   => $this->row,            // File\FileListData::row() of the image
 *       'event' => ['id' => 5, 'name' => 'La Palma'],  // the event of the image, or null
 *   ]],
 *
 * The white space around it is the one the image form printed before the preview was a snippet,
 * so the form prints the bytes of before (ImageScreensRenderingTest); the file ends inside PHP.
 * The lines of the size and the EXIF data start at column 0, so an image without them adds no white space.
 * See documentation_internal/concepts/image-screens.md, "The image form".
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_row = $values['row'];
$eventgallery_event = $values['event'] ?? null;
$eventgallery_id = (int)$eventgallery_row['id'];
// the size and the EXIF data of the image; EXIF values come from the uploaded file and are escaped
$eventgallery_size = $eventgallery_row['size'] ?? null;
$eventgallery_exif = $eventgallery_row['exif'] ?? [];

?>
            <div class="eg-file-preview">
                <?php if ($eventgallery_row['thumb'] !== ''): ?>
                    <a class="eg-files-thumb eg-file-preview__image" href="<?php echo esc_url($eventgallery_row['large']); ?>" data-eg-file-thumb
                       data-eg-lightbox="gallery" data-gid="gallery" data-pid="<?php echo esc_attr($eventgallery_id); ?>"
                       data-type="<?php echo esc_attr($eventgallery_row['video'] ? 'video' : 'image'); ?>"
                       data-width="<?php echo esc_attr($eventgallery_row['width']); ?>" data-height="<?php echo esc_attr($eventgallery_row['height']); ?>">
                        <img src="<?php echo esc_url($eventgallery_row['thumb']); ?>" alt="" width="96" height="72">
                        <span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_SHOW_LARGER', $eventgallery_row['file'])); ?></span>
                    </a>
                <?php endif; ?>
                <dl class="eg-file-preview__facts">
                    <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_FILE_FILENAME')); ?></dt>
                    <dd><code data-eg-file-name><?php echo esc_html($eventgallery_row['file']); ?></code></dd>
                    <?php if ($eventgallery_event !== null): ?>
                        <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_SUMMARY_EVENT')); ?></dt>
                        <dd><?php if ($this->offers('files')): ?><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=files&folderid=' . (int)$eventgallery_event['id'])); ?>"><?php echo esc_html($eventgallery_event['name']); ?></a><?php else: ?><?php echo esc_html($eventgallery_event['name']); ?><?php endif; ?></dd>
                    <?php endif; ?>
<?php if ($eventgallery_size !== null): ?>
                    <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_FILE_SIZE')); ?></dt>
                    <dd data-eg-file-size><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_SIZE', (int)$eventgallery_size['width'], (int)$eventgallery_size['height'])); ?></dd>
<?php endif; ?>
<?php foreach ($eventgallery_exif as $eventgallery_key => $eventgallery_value): ?>
                    <dt><?php echo esc_html($this->t((string)$eventgallery_key)); ?></dt>
                    <dd data-eg-file-exif="<?php echo esc_attr((string)$eventgallery_key); ?>"><?php echo esc_html((string)$eventgallery_value); ?></dd>
<?php endforeach; ?>
                </dl>
            </div>
            <?php
