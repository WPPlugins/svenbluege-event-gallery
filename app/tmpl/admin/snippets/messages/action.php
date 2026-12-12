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
 * The button of a row of the image reports which unpublishes or publishes its image and keeps the
 * report (messages.unpublishImage, messages.publishImage), posted by the list script of the
 * platform (js-grid-item-action) - for a report whose image exists, for a user whom the tasks
 * accept ($this->canChange); nothing else. The list prints it twice: in the last column and,
 * below md, under the image. See documentation_internal/concepts/image-reports.md, "The tasks".
 *
 *   $this->show('messages/action', ['i' => 0, 'exists' => true, 'published' => true, 'file' => 'a.jpg']);
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_i = (int)($values['i'] ?? 0);
$eventgallery_published = !empty($values['published']);

?>
                    <?php if (!empty($values['exists']) && $this->canChange):
                        $eventgallery_label = $this->t($eventgallery_published ? 'COM_EVENTGALLERY_MESSAGES_UNPUBLISH_IMAGE_OF' : 'COM_EVENTGALLERY_MESSAGES_PUBLISH_IMAGE_OF', (string)($values['file'] ?? '')); ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap js-grid-item-action"
                                data-item-id="cb<?php echo esc_attr($eventgallery_i); ?>" data-item-task="<?php echo esc_attr($eventgallery_published ? 'messages.unpublishImage' : 'messages.publishImage'); ?>"
                                data-eg-image-action="<?php echo esc_attr($eventgallery_published ? 'unpublish' : 'publish'); ?>"
                                aria-label="<?php echo esc_attr($eventgallery_label); ?>">
                            <?php echo esc_html($this->t($eventgallery_published ? 'COM_EVENTGALLERY_MESSAGES_UNPUBLISH_IMAGE' : 'COM_EVENTGALLERY_MESSAGES_PUBLISH_IMAGE')); ?>
                        </button>
                    <?php endif; ?>
                