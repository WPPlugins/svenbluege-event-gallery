<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Share;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Access\Reason;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Page\FormAnswer;

defined('ABSPATH') || exit;

/**
 * The image a form about an image names (the report, the image by mail). A form carries its image
 * in two hidden fields, and nothing stops somebody from posting something else, so the names are
 * worth nothing until they are looked up: whatever is stored or mailed afterwards is the image
 * found here, never the text which arrived.
 *
 * The question is the access policy's (ImageAccess::canSeeNamed()): the event published, visible
 * and unlocked, and then a published file of that name. **The event is asked before the file is
 * looked for**, so a visitor who may not see the event is answered the same for every name and
 * learns nothing about what the event holds.
 *
 * | The visitor                                  | Answer                                               |
 * |----------------------------------------------|------------------------------------------------------|
 * | may not see the event                        | ended, 404, "event not published"                    |
 * | sees the event, the file is not there or not published | ended, 404, "image not published"          |
 * | otherwise                                    | the file                                             |
 */
final class ImageOfTheForm
{
    /**
     * @return File|FormAnswer the image, or the answer which ends the request
     */
    public static function find(string $folderName, string $fileName): File|FormAnswer
    {
        $decision = ImageAccess::getInstance()->canSeeNamed($folderName, $fileName);

        if ($decision->because(Reason::NOT_PUBLISHED)) {
            return FormAnswer::ended(404, Container::translator()->t('COM_EVENTGALLERY_SINGLEIMAGE_NO_PUBLISHED_MESSAGE'));
        }

        if (!$decision->allowed) {
            return FormAnswer::ended(404, Container::translator()->t('COM_EVENTGALLERY_EVENT_NO_PUBLISHED_MESSAGE'));
        }

        return FileFactory::getInstance()->getFile($folderName, $fileName);
    }
}
