<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

// What this template is handed under a name it also uses for a variable of its own.
$eventgallery_file = $file ?? null;

/**
 * The anchor which opens a file in the lightbox. The attributes the lightbox and the
 * inline viewer read come from File::getLightboxAttributes(); the caller says which
 * gallery the lightbox walks through, which classes and further attributes the anchor
 * carries and what is inside it. Every thumbnail of the site - the thumbnail snippets,
 * the ajax layout, the single image page and the content plugin - prints its anchor
 * through this snippet. It shows the attributes as a list ($this->showAttributes(): name and
 * value escaped for an attribute) and, inside the anchor, the snippet the caller names: no
 * markup is handed over as a value (documentation_internal/concepts/output-contract.md). Until
 * the output contract the caller handed the inside over as a string, $this->anchorContent.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $file the file ($this->entry)
 * @var string|false|null $this->anchorGid the gallery; "gallery<rel><folder hash>" when left out,
 *                                          false for an anchor the lightbox does not bind to
 * @var string $this->anchorClass the classes of the anchor
 * @var array $this->anchorAttributes further attributes, attribute => value (not escaped)
 * @var string $this->anchorContentSnippet the snippet which prints the inside of the anchor:
 *                                         event/inc/tile_media (the picture of a tile),
 *                                         event/inc/thumb_lightbox_content (picture and caption),
 *                                         event/inc/anchor_thumbnail (the image alone); it reads
 *                                         $this->entry and $this->thumbnail
 */
$eventgallery_file = $this->entry;
$eventgallery_gid = $this->anchorGid ?? null;
if ($eventgallery_gid === null || $eventgallery_gid === '') {
    $eventgallery_gid = 'gallery' . ($this->rel ?? '') . md5($eventgallery_file->getFolderName());
} elseif ($eventgallery_gid === false) {
    $eventgallery_gid = null;
}
$eventgallery_attributes = array_merge($eventgallery_file->getLightboxAttributes($this->config, $eventgallery_gid), $this->anchorAttributes ?? []);

?><a class="<?php echo esc_attr($this->anchorClass ?? ''); ?>"<?php $this->showAttributes($eventgallery_attributes); ?>><?php IF (!empty($this->anchorContentSnippet)) { $this->show($this->anchorContentSnippet); } ?></a>
