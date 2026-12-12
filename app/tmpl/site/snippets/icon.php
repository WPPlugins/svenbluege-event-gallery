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
 * An icon of the sprite as an inline svg: what $this->showIcon() shows. Hidden from a screen
 * reader unless a label names it (concepts/frontend-design.md, "Icons"). The twin of
 * View\Icons::svg(), which returns the same markup as a string; both take their attributes
 * from Icons::attributes().
 *
 * The svg prints its attributes itself, as the snippet "attributes" does: an icon stands five
 * times on a thumbnail, and a snippet shown for each list of each icon was measured to cost a
 * fifth of the time a list of thumbnails takes
 * (decisions/output-contract.md). The file ends inside PHP, so no
 * line break follows the icon.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var array $values attributes: the attributes of the svg; href: the address of the glyph in the sprite
 */
?><svg<?php foreach ($values['attributes'] as $eventgallery_name => $eventgallery_value): ?> <?php echo esc_attr($eventgallery_name); ?>="<?php echo esc_attr($eventgallery_value); ?>"<?php endforeach; ?>><use href="<?php echo esc_url($values['href']); ?>"></use></svg><?php
