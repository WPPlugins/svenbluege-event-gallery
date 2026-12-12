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
 * The locked image which stands for the cover of an event the visitor may not open: what
 * event/inc/event_cover shows when the lists hide the cover or the visitor would not get it
 * (Helper\EventCover::isLocked()).
 * The file is a square, which the attributes say before it loads. The caller hands over the
 * address of the image - the platform knows where the media files of the package are - and the
 * alternative text. Until the output contract event_cover put this tag together as a string.
 * The file ends inside PHP, so no line break follows the tag.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var array $values src: the address of the locked image; alt: its alternative text
 */
?><img class="eg-img locked-event" width="1000" height="1000" loading="lazy" decoding="async" src="<?php echo esc_url($values['src'] ?? ''); ?>" alt="<?php echo esc_attr($values['alt'] ?? ''); ?>"><?php
