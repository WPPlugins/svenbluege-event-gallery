<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\ContentTag;

defined('ABSPATH') || exit;

/**
 * What one content tag renders (TagRenderer).
 */
final class TagResult
{
    /** @var string the HTML or the words which take the place of the tag; '' for nothing */
    public string $html;

    /**
     * @var bool whether the result is a block - the images of an event, a text with paragraphs,
     *           a figure - or nothing. A block does not belong into the paragraph an editor
     *           wrote the tag into; a line of text - a title, an image, the locked placeholder -
     *           stays in it.
     */
    public bool $block;

    public function __construct(string $html, bool $block)
    {
        $this->html = $html;
        $this->block = $block;
    }
}
