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
 * The line of data beside the name of an event: its date as a <time>, the number of its images
 * and its hits, as many of them as the caller hands over (Helper\EventMeta::parts(), which
 * leaves out what the options hide), joined by a middle dot which a screen reader skips. The
 * space before the dot does not break, and the space after it stands outside the hidden span,
 * so a screen reader still hears the parts apart. The head of an event page prints its eyebrow
 * line with it (event/inc/header); the element around the line is the caller's, who prints
 * none when there is no part.
 *
 * The twin of EventMeta::render(), which returns the same line as a string from the same list -
 * the line EventMeta::line() makes of date(), imageCount() and hits() - for a template which is
 * not converted to the output contract and for an override. The file ends inside PHP, so no
 * line break follows the line.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var array $values parts: the parts in their order, each with its text and, for the date,
 *                    its datetime; timeClass: the classes of the <time>, none by default
 */
$eventgallery_timeClass = (string) ($values['timeClass'] ?? '');
$eventgallery_first = true;

foreach ($values['parts'] ?? [] as $eventgallery_part):
    // a part without a text is no part
    if ((string) ($eventgallery_part['text'] ?? '') === ''):
        continue;
    endif;
    if (!$eventgallery_first): ?><span class="eg-meta-sep" aria-hidden="true">&nbsp;·</span> <?php endif;
    $eventgallery_first = false;
    if (isset($eventgallery_part['datetime'])):
        ?><time<?php if ($eventgallery_timeClass !== ''): ?> class="<?php echo esc_attr($eventgallery_timeClass); ?>"<?php endif; ?> datetime="<?php echo esc_attr($eventgallery_part['datetime']); ?>"><?php echo esc_html($eventgallery_part['text']); ?></time><?php
    else:
        echo esc_html($eventgallery_part['text']);
    endif;
endforeach;
