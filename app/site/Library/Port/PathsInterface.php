<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * Where the platform keeps the images of the local events and the thumbnails made of them:
 * the two folders, the addresses under which the web server hands them out, and the address
 * which renders a thumbnail on demand, if the platform has one. And two places the making of
 * a thumbnail asks for: the folder for a file which lives as long as a request, and the file
 * of an image a site owner chose for a watermark. And the address of a file the package itself
 * brings in its media folder (assetUrl()).
 *
 * On Joomla these are `images/eventgallery` and `images/eventgallery_generated` below the
 * root of the site, unless the site says otherwise in its config_override.php
 * (Platform\Joomla\JoomlaPaths); on WordPress two folders below the upload folder.
 *
 * Asking creates nothing: the code which writes into a folder creates and protects it.
 */
interface PathsInterface
{
    /**
     * @return string the folder with one folder per local event, which holds the images as
     *                they were uploaded. Ends with the directory separator.
     */
    public function images(): string;

    /**
     * @return string the folder with one folder per local event, which holds the thumbnails.
     *                Ends with the directory separator.
     */
    public function thumbnails(): string;

    /**
     * The caches of the application which Clear Cache may empty, by their names: `images` is
     * thumbnails(), the folder with one folder per event; the others are the caches of the
     * services the platform carries - on Joomla `googlephotos`, `googlephotossharedpage`,
     * `flickr` and `general`, on WordPress none (Backend\CacheApi).
     *
     * @return array<string, string> name => folder, each ending with the directory separator
     */
    public function cacheFolders(): array;

    /**
     * @return string the address of images(), with scheme and host, without a slash at its end
     */
    public function imagesUrl(): string;

    /**
     * @param bool $pathOnly only the path, without scheme and host
     * @return string the address of thumbnails(), without a slash at its end
     */
    public function thumbnailsUrl(bool $pathOnly = false): string;

    /**
     * The address which renders the thumbnail of a local image on demand: it checks who
     * asks, makes the thumbnail if the cache has none and sends it. The caller names the
     * image in the query - `width`, `folder` and `file`, added with `?`, or with `&` when the
     * address has a query already (File\LocalFile).
     *
     * null says that the platform has no such address. A thumbnail is then the file below
     * thumbnailsUrl(), whatever the site chose, and nothing may deny the web server that
     * folder (Common\Security::reconcileImageCacheProtection()).
     *
     * @param bool $pathOnly without scheme and host
     * @return string|null the address without the query of an image, or null
     */
    public function thumbnailRendererUrl(bool $pathOnly = false): ?string;

    /**
     * The folder for a file which lives as long as a request - the still of a video its
     * thumbnails are made of (Common\ImageProcessor): the one the platform itself writes such
     * files to, which a host may have put elsewhere than the temporary folder of the system.
     *
     * @return string the folder, without a directory separator at its end
     */
    public function temporary(): string;

    /**
     * The file of an image a site owner chose from the media of the site, from what the record
     * holds of it: the value the field of the platform stored, which is the platform's to read
     * (the image of a watermark, Library\Watermark).
     *
     * @param string $stored the value of the record
     * @return string the full path of the file, whether it exists or not
     */
    public function mediaFile(string $stored): string;

    /**
     * The folder the media field of the platform offers the media of the site from: what a site
     * owner may choose for a watermark. A file mediaFile() names for a value somebody posted is
     * taken only when it lies below this folder (the preview of the posted fields of a watermark,
     * Administrator\Library\Watermark\WatermarkPreview::safeImage()): a value of a request may
     * name any path.
     *
     * @return string the full path, ending with the directory separator
     */
    public function mediaFolder(): string;

    /**
     * The stored value for a media file the application itself puts into the media of the
     * site - a watermark image which came with the data of another site (concepts/transfer.md) -,
     * by its base name: what a media field of this platform would store for it, so mediaFile()
     * of the answer is where the file is written to.
     */
    public function importedMediaFile(string $basename): string;

    /**
     * The address of a file the package brings with it in its media folder -
     * media/com_eventgallery on Joomla, media/ in the folder of the WordPress plugin -, for a
     * template which shows such a file itself: the image which stands for the cover of an event
     * the visitor may not see, the image the stage of the ajax layout shows until the first
     * image arrived (View\PageAssets::NO_ACCESS_IMAGE, LOADING_IMAGE). Not the image of a
     * record, which mediaFile() reads, and not the bundle a page loads, which each shell hands
     * to its platform (View\PageAssets::files()).
     *
     * @param string $file     the path below the media folder, e.g. frontend/images/loading.svg
     * @param bool   $pathOnly only the path, without scheme and host
     * @return string the address of the file, whether it exists or not
     */
    public function assetUrl(string $file, bool $pathOnly = false): string;

    /**
     * The file of a file the package brings in its media folder, the counterpart of assetUrl():
     * the demo image the test mail of an email template carries.
     *
     * @param string $file the path below the media folder, e.g. backend/img/watermark-small-landscape.jpg
     * @return string the full path, whether the file exists or not
     */
    public function assetFile(string $file): string;

    /**
     * The folders the files of the mails are read from (the templates, the frame, the building
     * blocks and the demo data), first to last: a folder of the site which overrides the
     * shipped files, where the platform has one and it exists, and the folder the package ships
     * as the last one.
     *
     * @return string[] full paths without a separator at their end
     */
    public function mailTemplateFolders(): array;

    /**
     * The file of an attachment of an email template, by the name the template stores: a PDF
     * file below mediaFolder() (the rule is Mail\EmailTemplateRecord::attachmentFile()).
     *
     * @return string|null the full path, whether the file exists or not; null for a name the
     *                     template may not send, which the mail leaves out
     */
    public function mailAttachment(string $name): ?string;

    /**
     * An image a site owner chose from the media of the site, as a mail shows it (the logo of
     * the mails): its absolute address and the size the platform knows of it.
     *
     * @param string $stored the value of the option
     * @return array{url: string, width: int, height: int} url '' when there is no image; a size
     *         the platform does not know is 0
     */
    public function mediaImage(string $stored): array;
}
