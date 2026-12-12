<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Helper\CardHeading;

defined('ABSPATH') || exit;

/**
 * The name of an event in a card of the events - the grid (events/default_event) and the tiles
 * (events/tiles_event): a heading one level below the title of the page or the section the card
 * stands in, with the link to the event inside, which the stylesheet stretches over the card
 * (components/card.less). Helper\CardHeading says the level: h2 on a page, h3 below the heading
 * "Galleries" of a categories page, h4 in a module.
 *
 * Each heading stands here as markup: a template prints no tag whose name is a value, because
 * no context of the output contract says "the name of a tag" (concepts/output-contract.md) -
 * until the contract the two cards wrote what CardHeading::tag() returns into the tag. The
 * head of an event page has a snippet of its own (event/inc/heading): its heading is an option
 * of the site and holds no link. The file ends inside PHP, so no line break follows the heading.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var array $values link: the address of the event; text: its name, a text of an editor
 */
$eventgallery_tag = CardHeading::tag($this);
$eventgallery_link = $values['link'] ?? '';
$eventgallery_text = $values['text'] ?? '';

if ($eventgallery_tag === 'h3'): ?><h3 class="eg-card__event-title"><a href="<?php echo esc_url($eventgallery_link); ?>"><?php echo wp_kses_post($eventgallery_text); ?></a></h3><?php
elseif ($eventgallery_tag === 'h4'): ?><h4 class="eg-card__event-title"><a href="<?php echo esc_url($eventgallery_link); ?>"><?php echo wp_kses_post($eventgallery_text); ?></a></h4><?php
else: ?><h2 class="eg-card__event-title"><a href="<?php echo esc_url($eventgallery_link); ?>"><?php echo wp_kses_post($eventgallery_text); ?></a></h2><?php
endif;
