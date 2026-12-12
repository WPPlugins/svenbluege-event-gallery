<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Gdpr\PersonalData;

defined('ABSPATH') || exit;

/**
 * When a report of the image reports came and from whom: the date, and the email address as a
 * mailto link - only for a valid address, else as text -, or "No email address given". A visitor
 * typed the address: it is printed through its context. The list prints it twice: in the column
 * and, below md, under the image. See documentation_internal/concepts/image-reports.md, "The list".
 *
 *   $this->show('messages/sender', ['date' => '30 October 2026 10:00', 'email' => 'anna@example.com']);
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_date = (string)($values['date'] ?? '');
$eventgallery_email = (string)($values['email'] ?? '');

?>
                    <span class="eg-reports__date"><?php echo esc_html($eventgallery_date); ?></span>
                    <?php if ($eventgallery_email !== '' && PersonalData::isEmail($eventgallery_email)): ?>
                        <a class="eg-reports__email" href="<?php echo esc_url('mailto:' . $eventgallery_email); ?>"
                           title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_MESSAGES_WRITE_TO', $eventgallery_email)); ?>"><?php echo esc_html($eventgallery_email); ?></a>
                    <?php elseif ($eventgallery_email !== ''): ?>
                        <span class="eg-reports__email"><?php echo esc_html($eventgallery_email); ?></span>
                    <?php else: ?>
                        <span class="eg-list-muted"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_NO_EMAIL')); ?></span>
                    <?php endif; ?>
                