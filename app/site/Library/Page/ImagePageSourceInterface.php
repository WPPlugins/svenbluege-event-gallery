<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;

defined('ABSPATH') || exit;

/**
 * What the page of an image (ImagePage) reads where a platform may have its own way:
 * ImagePageSource is the way of shared code.
 */
interface ImagePageSourceInterface
{
    /**
     * The event of that name, null when there is none. The page asks it before the image,
     * and the image only for a visitor the event lets in.
     */
    public function event(string $name): ?object;

    /**
     * The image of that name in the event of that name for a page with this configuration:
     * an object with the properties of ImageInEvent, `file` null when there is no such image.
     */
    public function image(string $folderName, string $fileName, Main $config): object;
}
