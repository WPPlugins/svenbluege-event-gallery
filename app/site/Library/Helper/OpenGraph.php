<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\Access\DownloadPurpose;
use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Port\DocumentInterface;

defined('ABSPATH') || exit;

/**
 * The Open Graph tags of the event page and the single image page: what a social
 * network shows when a link to the page is posted (concepts/sharing.md, "What a social
 * network reads"). Until 7.0.0 each view wrote them on its own, and the single image page
 * gave every image without a title of its own the name of the event as its title, often no
 * description and no card type for X (SHR-6).
 *
 * The tags go to the document port, which the platform prints in the head of the page; the
 * class names no platform (decisions/platform-ports.md). Until
 * 2026-10-12 it took the document of Joomla as its first argument.
 *
 * Both methods take a document as their last argument: a page assembler hands in the head of
 * its answer (Page\Head, made over the document of the platform so that the description of
 * the page is found), and the tags are part of the answer instead of being written at once
 * (decisions/page-assemblers.md). Without one they go to the document of the
 * platform, as before.
 */
final class OpenGraph
{
    /**
     * The longest description the tags carry: the networks show two or three lines.
     */
    private const DESCRIPTION_LENGTH = 300;

    /**
     * The tags of the event page: the name and the text of the event, and its cover as the
     * image.
     *
     * @param DocumentInterface|null $document where the tags go; the document of the platform without one
     */
    public static function addEventTags(Folder $folder, Main $config, ?DocumentInterface $document = null): void
    {
        $document ??= Container::document();
        self::addSiteTags($document);
        $document->setOpenGraph('og:title', self::plain($folder->getDisplayName()));
        self::addDescription($document, self::plain($folder->getText()));

        $files = $folder->getFiles(0, 1, 1);
        self::addImage($document, count($files) > 0 ? $files[0] : null, $config, null);
    }

    /**
     * The tags of the single image page and of the page a shared link opens.
     *
     * - og:title: the name of the event with the title of the image, or - for an image
     *   without one - "<event>: image N of M", so every image of an event has its own title;
     * - og:description: the caption of the image, else the text of the event, else the
     *   description of the document (the meta description of the event or the menu item),
     *   else the date of the event; the meta description of a document without one gets it
     *   too;
     * - og:url: the address of the page;
     * - og:image with its size and its alt text, and twitter:card, when the policy hands the
     *   image out as a share preview.
     *
     * @param int|null $position the place of the image in its event, counted from 1
     * @param int|null $count the number of images of the event
     * @param string|null $url the absolute address of the page
     * @param DocumentInterface|null $document where the tags go and where the description of
     *                                         the page is read; the document of the platform without one
     */
    public static function addImageTags(Folder $folder, File $file, Main $config, ?int $position = null, ?int $count = null, ?string $url = null, ?DocumentInterface $document = null): void
    {
        $document ??= Container::document();
        self::addSiteTags($document);

        $event = self::plain($folder->getDisplayName());
        if ($event === '') {
            $event = $file->getFolderName();
        }
        $imageTitle = self::plain($file->getFileTitle());
        if ($imageTitle !== '') {
            $title = $event . ' - ' . $imageTitle;
        } elseif ($position !== null && $count !== null) {
            $title = Container::translator()->t('COM_EVENTGALLERY_IMAGE_ALT_POSITION', $event, $position, $count);
        } else {
            $title = $event;
        }
        $document->setOpenGraph('og:title', $title);

        $description = self::plain($file->getFileCaption());
        if ($description === '') {
            $description = self::plain($folder->getText());
        }
        if ($description === '') {
            $description = self::plain($document->description());
        }
        if ($description === '' && $folder->getDate() !== '') {
            // the event and its date without the weekday, as the cards write it ("La Palma, 4 October 2026")
            $description = $event . ', ' . EventMeta::dateText($folder);
        }
        self::addDescription($document, $description);
        if ($description !== '' && self::plain($document->description()) === '') {
            $document->setDescription($description);
        }

        if ($url !== null && $url !== '') {
            $document->setOpenGraph('og:url', $url);
        }

        self::addImage($document, $file, $config, $file->getAltPlainText($position, $count));
    }

    /**
     * The name of the site and the language of the page.
     */
    private static function addSiteTags(DocumentInterface $document): void
    {
        $siteName = self::plain($document->siteName());
        if ($siteName !== '') {
            $document->setOpenGraph('og:site_name', $siteName);
        }

        // the language of the page, which is the language its texts are translated to
        $language = Container::translator()->tag();
        if ($language !== '') {
            // en-GB -> en_GB, the form Open Graph knows
            $parts = explode('-', $language);
            $document->setOpenGraph('og:locale', strtolower($parts[0]) . (isset($parts[1]) ? '_' . strtoupper($parts[1]) : ''));
        }
    }

    private static function addDescription(DocumentInterface $document, string $description): void
    {
        if ($description === '') {
            return;
        }
        if (mb_strlen($description) > self::DESCRIPTION_LENGTH) {
            $description = rtrim(mb_substr($description, 0, self::DESCRIPTION_LENGTH - 1)) . '…';
        }
        $document->setOpenGraph('og:description', $description);
    }

    /**
     * og:image and its size, when the sharing button is on and the policy hands the image
     * out as a share preview: the large image, which the sharing route delivers - for a video
     * its still, a JPEG, so the image of a video page or of an event whose first file is a video
     * is never the video file (until the review of #1894 the route sent the video). With it the
     * card type of X: the large image (X has no Open Graph fallback for the card type).
     *
     * Facebook renders a card before it fetched the image. Without the dimensions the preview
     * stays empty on the very first share of a link.
     */
    private static function addImage(DocumentInterface $document, ?File $file, Main $config, ?string $alt): void
    {
        if ($file === null || !$config->getSocial()->doUseSocialSharingButton()) {
            return;
        }

        if (!ImageAccess::getInstance()->withConfig($config)->download($file, DownloadPurpose::SharePreview)->allowed) {
            return;
        }

        // the plain address: the document escapes its meta data itself (an address escaped for
        // an attribute came out as &amp;amp; and broke on a site without search engine
        // friendly URLs)
        $document->setOpenGraph('og:image', $file->getSharingImageUrl(false));

        $width = $file->getSharingImageWidth();
        $height = $file->getSharingImageHeight();
        if ($width > 0 && $height > 0) {
            $document->setOpenGraph('og:image:width', (string) $width);
            $document->setOpenGraph('og:image:height', (string) $height);
        }
        if ($alt !== null && $alt !== '') {
            $document->setOpenGraph('og:image:alt', $alt);
        }

        $document->setOpenGraph('og:type', 'website');
        $document->setMeta('twitter:card', 'summary_large_image');
    }

    /**
     * A text as one line of plain text: no tags, no entities, one space between words. The tags
     * are taken out by the text filter of the platform: on Joomla PHP's strip_tags(), which this
     * method called itself - a function the scanner of WordPress.org refuses in the code of a
     * plugin, so shared code asks the port for it.
     */
    private static function plain(?string $text): string
    {
        $text = html_entity_decode(Container::textFilter()->withoutTags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
