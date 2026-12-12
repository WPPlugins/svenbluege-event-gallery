<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;

defined('ABSPATH') || exit;

/**
 * The cart connector: the link from an image to its product page in another shop. The option
 * "External cart link" of the site is a pattern, and this class writes the link of one image
 * from it: `{folder}`, `{file}`, `{fileBase}` (the file name without its ending) and, for an
 * event which stands in a category, `{categoryId}`, `{categorySlug}` and `{categoryTitle}` are
 * replaced; for an event without a category the last three stay as they are written.
 *
 * The pattern is an option of the site, and nothing else sets it: it is asked of the
 * configuration of the site (Configuration\Main, which reads the settings port). Until
 * 2026-10-13 it was read from the options of the request, as the application of Joomla hands
 * them out - the options of the component which answers the request, with those of the menu
 * item on top. On a page of Event Gallery that is the same value. On a page of another
 * component - an article with a content tag, a page with a module - it was the option of that
 * component, which has none of this name: the button of the cart connector was there, by the
 * option of Event Gallery, and its link was empty.
 *
 * Whether a page shows the connector at all is not asked here: a template asks its view
 * context for the control ($this->offers('cart')) and the options for the button
 * (Configuration\Cart::doShowCartConnector()) before it asks for a link.
 */
class CartConnector
{

    /**
     * @param $file File
     * @return string the link of the image; '' while the option names no pattern
     */
    public static function getLink($file)
    {
        $linkPattern = Main::getInstance()->getCart()->getCartConnectorLink();

        $fileBase = pathinfo($file->getFileName(), PATHINFO_FILENAME);


        $linkPattern = str_replace('{folder}', $file->getFolderName(), $linkPattern);
        $linkPattern = str_replace('{file}', $file->getFileName(), $linkPattern);
        $linkPattern = str_replace('{fileBase}', $fileBase, $linkPattern);
        if ($file->getFolder()->getCategory() != null) {
            $linkPattern = str_replace('{categoryId}', $file->getFolder()->getCategory()->id, $linkPattern);
            $linkPattern = str_replace('{categorySlug}', $file->getFolder()->getCategory()->slug, $linkPattern);
            $linkPattern = str_replace('{categoryTitle}', $file->getFolder()->getCategory()->title, $linkPattern);
        }

        return $linkPattern;
    }
}
