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
 * The name of an event in its heading: the heading the option "Event Headline" says, H1 to H6
 * (Configuration\EventsList::getEventHeadTag(); H1 for anything else). The head of an event page
 * (event/inc/header) shows it, and the password page will. The twin of
 * EventsList::renderEventHeadTag(), which returns the same markup as a string for a template
 * which is not converted to the output contract and for an override.
 *
 * Each heading stands here as markup: a template prints no tag whose name is a value, because
 * no context of the output contract says "the name of a tag" (concepts/output-contract.md). The
 * tag is written in capitals, as the option stores it and as the page printed it until now. The
 * file ends inside PHP, so no line break follows the heading.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var array $values text: the name of the event, a text of an editor; class: the classes of the heading
 */
$eventgallery_tag = $this->config->getEventsList()->getEventHeadTag();
$eventgallery_class = $values['class'] ?? '';
$eventgallery_text = $values['text'] ?? '';

if ($eventgallery_tag === 'H2'): ?><H2 class="<?php echo esc_attr($eventgallery_class); ?>"><?php echo wp_kses_post($eventgallery_text); ?></H2><?php
elseif ($eventgallery_tag === 'H3'): ?><H3 class="<?php echo esc_attr($eventgallery_class); ?>"><?php echo wp_kses_post($eventgallery_text); ?></H3><?php
elseif ($eventgallery_tag === 'H4'): ?><H4 class="<?php echo esc_attr($eventgallery_class); ?>"><?php echo wp_kses_post($eventgallery_text); ?></H4><?php
elseif ($eventgallery_tag === 'H5'): ?><H5 class="<?php echo esc_attr($eventgallery_class); ?>"><?php echo wp_kses_post($eventgallery_text); ?></H5><?php
elseif ($eventgallery_tag === 'H6'): ?><H6 class="<?php echo esc_attr($eventgallery_class); ?>"><?php echo wp_kses_post($eventgallery_text); ?></H6><?php
else: ?><H1 class="<?php echo esc_attr($eventgallery_class); ?>"><?php echo wp_kses_post($eventgallery_text); ?></H1><?php
endif;
