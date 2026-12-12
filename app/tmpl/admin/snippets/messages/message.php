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
 * The message of a row of the image reports, its line breaks kept. A visitor wrote it: it is
 * printed as text, the breaks are the only markup: a <br /> in front of each line break, as
 * nl2br() writes it. The list prints it twice: in the column and, below md, under the image. See
 * documentation_internal/concepts/image-reports.md, "The list".
 *
 *   $this->show('messages/message', ['message' => trim((string)$item->message)]);
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_message = (string)($values['message'] ?? '');
// the lines, and between them the line break each ended with (the line breaks nl2br() knows)
$eventgallery_parts = preg_split('/(\r\n|\n\r|\n|\r)/', $eventgallery_message, -1, PREG_SPLIT_DELIM_CAPTURE);

?>
                    <?php if ($eventgallery_message !== ''): ?>
                        <span class="eg-reports__message"><?php foreach ($eventgallery_parts as $eventgallery_n => $eventgallery_part): ?><?php if ($eventgallery_n % 2 === 1): ?><br /><?php endif; ?><?php echo esc_html($eventgallery_part); ?><?php endforeach; ?></span>
                    <?php endif; ?>
                