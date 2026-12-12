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
 * The <img> of a thumbnail: what $this->showThumbnail() shows, from the attributes
 * File::getThumbnailAttributes() names - the ladder in srcset, the sizes, the proportions, lazy
 * or eager, the alt text last (concepts/frontend-design.md, "Images"). The twin of
 * File::getThumbnailTag(), which returns the same tag as a string.
 *
 * The tag prints its attributes itself, as the snippet "attributes" does (it stands once per
 * image of a list; see the snippet "icon"). The file ends inside PHP, so no line break follows
 * the tag.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var array<string, string> $values the attributes of the image, name => value
 */
?><img<?php foreach ($values as $eventgallery_name => $eventgallery_value): ?> <?php echo esc_attr($eventgallery_name); ?>="<?php echo esc_attr($eventgallery_value); ?>"<?php endforeach; ?>><?php
