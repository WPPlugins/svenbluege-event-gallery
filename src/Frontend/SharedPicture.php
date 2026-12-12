<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Head;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * The picture a network loads for a shared link: what the sharing route of the Joomla
 * component is (`view=download&is_for_sharing=true`, the purpose `SharePreview` of the access
 * policy).
 *
 * On WordPress it is no route of its own. It is the thumbnail of the image at the address
 * every guest gets it at - the thumbnail route (Thumbnails\ThumbnailRoute), or the file where
 * the site hands thumbnails out as files -, in the smallest size of the thumbnail ladder which
 * is WIDTH pixels wide or wider: the width the networks ask for a large card. One address for
 * the tag `og:image` of the page of an image and of the page a shared link opens, and for the
 * media of Pinterest in the share dialog.
 *
 * **One rule for who may load it: what a guest may see.** A crawler is a guest. The picture
 * exists for an image a shared cache may keep for everybody
 * (Access\ImageAccess::isPublicThumbnail(): a published image of an event which is published
 * without an end, has no password and is visible for everybody) - and for no other: an image
 * of a protected event has no picture, whoever asks, also who unlocked the event or is in its
 * roles. The thumbnail route asks the access policy again when the picture is loaded
 * (canSeeThumbnail()), so an address somebody kept is "not found" once the event got a
 * password. A video has no thumbnail in the plugin yet, and no picture.
 *
 * **The head of a page names it where the site shares** (tell()): with the option "Sharing
 * button" on, as the component does it (Helper\OpenGraph::addImage()) - a site which shares
 * nothing hands the networks no picture either. The shared code names the sharing route with
 * the size of the large image; the page of the plugin says the address and the size of the
 * thumbnail it hands out, and takes back what shared code said where there is no picture.
 */
final class SharedPicture
{
    /** The width of the picture a shared link shows: what the networks ask for a large card. */
    public const WIDTH = 1200;

    /**
     * The picture of an image.
     *
     * @return array{url: string, width: int, height: int}|null null for an image which has none
     */
    public static function of(File $image): ?array
    {
        if (Plugin::leavesOut($image) || !ImageAccess::getInstance()->isPublicThumbnail($image)) {
            return null;
        }

        $address = '';
        $width = 0;
        foreach ($image->getThumbnailLadder() as $url => $step) {
            $address = (string) $url;
            $width = (int) $step;
            if ($width >= self::WIDTH) {
                break;
            }
        }
        if ($address === '' || !preg_match('~^https?://~i', $address)) {
            return null;
        }

        $height = 0;
        if ($width > 0 && (int) $image->getWidth() > 0 && (int) $image->getHeight() > 0) {
            $height = (int) round($width * (int) $image->getHeight() / (int) $image->getWidth());
        }

        return ['url' => $address, 'width' => $width, 'height' => $height];
    }

    /**
     * Tells the head of a page the picture of a shared link - `og:image` with its size and its
     * words, and the large card of X -, or takes the picture out of it: for a site whose
     * sharing button is off, and for an image without a picture.
     *
     * @param File|null   $image the image of the page: the image itself, or the cover of an event
     * @param string|null $alt   the words of the image, none for a cover
     */
    public static function tell(Head $head, Main $config, ?File $image, ?string $alt = null): void
    {
        $picture = $image !== null && $config->getSocial()->doUseSocialSharingButton() ? self::of($image) : null;
        $sized = $picture !== null && $picture['width'] > 0 && $picture['height'] > 0;

        // an empty value takes a tag out of the document (Platform\WordPressDocument)
        $head->setOpenGraph('og:image', $picture !== null ? $picture['url'] : '');
        $head->setOpenGraph('og:image:width', $sized ? (string) $picture['width'] : '');
        $head->setOpenGraph('og:image:height', $sized ? (string) $picture['height'] : '');
        $head->setOpenGraph('og:image:alt', $picture !== null ? (string) $alt : '');
        $head->setMeta('twitter:card', $picture !== null ? 'summary_large_image' : '');
        if ($picture !== null) {
            $head->setOpenGraph('og:type', 'website');
        }
    }

    /**
     * The address of the picture of the image of that name in the event of that name; '' for
     * a name the site does not have and for an image without a picture. What the URL builder
     * answers for the sharing route of the application (Platform\WordPressUrlBuilder).
     */
    public static function address(string $folder, string $file): string
    {
        if ($folder === '' || $file === '') {
            return '';
        }

        try {
            $image = FileFactory::getInstance()->getFile($folder, $file);
        } catch (\Throwable $problem) {
            // an image of a kind the plugin does not carry, a row without its event
            return '';
        }

        return $image instanceof File ? (string) (self::of($image)['url'] ?? '') : '';
    }
}
