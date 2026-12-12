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
 * A list of attributes inside a tag, a space in front of each: what $this->showAttributes()
 * shows. Name and value are escaped for an attribute; a value which comes escaped (the alt
 * text of a thumbnail, the classes of an image tag) stays as it is. The twin of
 * View\Attributes::render(), which returns the same as a string. The attributes of a slider
 * and of the lightbox anchor are printed here; the snippets "icon" and "thumbnail", which are
 * shown far more often, carry the same loop themselves.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var array<string, mixed> $values the attributes, name => value
 */
foreach ($values as $eventgallery_name => $eventgallery_value): ?> <?php echo esc_attr($eventgallery_name); ?>="<?php echo esc_attr($eventgallery_value); ?>"<?php endforeach;
