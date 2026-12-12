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
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;

defined('ABSPATH') || exit;

/**
 * The event and the image of the page of an image as shared code reads them: the event of
 * the factory of the events, and the image with its neighbours. A platform which does one of
 * them its own way extends it.
 */
class ImagePageSource implements ImagePageSourceInterface
{
    public function event(string $name): ?object
    {
        return FolderFactory::getInstance()->getFolder($name);
    }

    /**
     * The image with its neighbours in the order of the options of the page, on the page of
     * the event the options cut.
     *
     * @return ImageInEvent
     */
    public function image(string $folderName, string $fileName, Main $config): object
    {
        $options = $config->getEventsList();
        $folder = $folderName === '' ? null : FolderFactory::getInstance()->getFolder($folderName);

        return ImageInEvent::find(
            $folder,
            $fileName,
            $options->getSortFilesByColumn(),
            $options->getSortFilesByDirection(),
            $options->doEventPaging() ? max(0, (int) $options->getMaxImagesPerPage()) : 0
        );
    }
}
