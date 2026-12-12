<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Folder\FlickrFolder;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\EmailTemplateRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Port\PathsInterface;
use Svenbluege\Eventgallery\WordPress\Frontend\Assets;
use Svenbluege\Eventgallery\WordPress\Thumbnails\ThumbnailRoute;

defined('ABSPATH') || exit;

/**
 * The folders of the images on WordPress: two folders below the upload folder of the site,
 * `eventgallery` for the images as they were uploaded and `eventgallery_generated` for the
 * thumbnails - the names they have below `images/` on Joomla.
 *
 * The upload folder is asked every time: a network of sites has one per site, and it
 * changes when the site is switched. It is the base of the upload folder, not the folder of
 * the current month, and asking creates nothing (wp_get_upload_dir()).
 *
 * And the address of a file the plugin brings itself, in its media folder (assetUrl()).
 */
final class WordPressPaths implements PathsInterface
{
    /** The folder of the images below the upload folder. */
    public const IMAGES = 'eventgallery';

    /** The folder of the thumbnails below the upload folder. */
    public const THUMBNAILS = 'eventgallery_generated';

    /** The folder of the caches of the connectors (Flickr, the shared pages) below the upload folder. */
    public const CACHES = 'eventgallery_cache';

    public function images(): string
    {
        return self::folder(self::IMAGES);
    }

    public function thumbnails(): string
    {
        return self::folder(self::THUMBNAILS);
    }

    /**
     * The thumbnails, and - where the plugin has the folders on Flickr and on a shared page of
     * Google Photos (the paid plugin) - the caches of their connectors below one folder of the upload
     * folder. No cache of the picker of Google Photos and no general cache: the plugin has neither.
     */
    public function cacheFolders(): array
    {
        $folders = ['images' => $this->thumbnails()];
        if (class_exists(FlickrFolder::class)) {
            $folders['googlephotossharedpage'] = self::folder(self::CACHES . '/googlephotossharedpage');
            $folders['flickr'] = self::folder(self::CACHES . '/flickr');
        }

        return $folders;
    }

    public function imagesUrl(): string
    {
        return self::url(self::IMAGES);
    }

    public function thumbnailsUrl(bool $pathOnly = false): string
    {
        $url = self::url(self::THUMBNAILS);

        return $pathOnly ? (string) wp_parse_url($url, PHP_URL_PATH) : $url;
    }

    /** A folder of its own below the upload folder, beside the images and the thumbnails. */
    public function importedMediaFile(string $basename): string
    {
        return 'eventgallery_watermarks/' . basename($basename);
    }

    /**
     * The address of the plugin which asks who wants a thumbnail, makes it if it is missing
     * and sends it: `/?eventgallery_thumbnail=1` at the home of the site
     * (Thumbnails\ThumbnailRoute). It is the address of every thumbnail of a local image
     * unless the site asks for files (the option "Use precalculated thumbs for local images",
     * which File\LocalFile reads): then a thumbnail is the file below thumbnailsUrl().
     */
    public function thumbnailRendererUrl(bool $pathOnly = false): ?string
    {
        return ThumbnailRoute::url($pathOnly);
    }

    /** get_temp_dir(): WP_TEMP_DIR when the site sets it, else the temporary folder of the system or of the uploads. */
    public function temporary(): string
    {
        return untrailingslashit(get_temp_dir());
    }

    /**
     * A path below the upload folder, as WordPress itself keeps the file of an attachment
     * (`_wp_attached_file`): `2026/10/logo.png`. No screen of the plugin stores such a value
     * yet; the one which edits a watermark stores this.
     */
    public function mediaFile(string $stored): string
    {
        return rtrim(wp_get_upload_dir()['basedir'], '/\\') . '/' . ltrim($stored, '/\\');
    }

    /** The upload folder of the site, the base of mediaFile(). */
    public function mediaFolder(): string
    {
        return rtrim(wp_get_upload_dir()['basedir'], '/\\') . DIRECTORY_SEPARATOR;
    }

    /**
     * The media folder of the plugin, media/ in its own folder, which the build fills from the
     * media folder of the component (build-manifest.json): the address WordPress gives a file
     * of a plugin (plugins_url(), through Frontend\Assets, which loads the bundle from the same
     * folder). The image of an event the visitor may not see is the file of the plugin - no
     * constant of a site stands in for it here.
     */
    public function assetUrl(string $file, bool $pathOnly = false): string
    {
        $url = Assets::address(ltrim($file, '/'));

        return $pathOnly ? (string) wp_parse_url($url, PHP_URL_PATH) : $url;
    }

    /** The media folder of the plugin, beside assetUrl(). */
    public function assetFile(string $file): string
    {
        return \dirname(EVENTGALLERY_PLUGIN_FILE) . '/' . Assets::MEDIA . '/' . ltrim($file, '/');
    }

    /**
     * The folder the plugin ships, app/tmpl/site/mail (the build copies tmpl/mail of the
     * component there). No override folder: a theme overrides no template of the plugin in the
     * first release, and the mails follow that.
     */
    public function mailTemplateFolders(): array
    {
        return [\dirname(EVENTGALLERY_PLUGIN_FILE) . '/app/tmpl/site/mail'];
    }

    /** A PDF file below the upload folder, where the media of the site are. */
    public function mailAttachment(string $name): ?string
    {
        return EmailTemplateRecord::attachmentFile($this->mediaFolder(), $name);
    }

    /**
     * The id of an attachment of the media library (the size of its full image), an absolute
     * address, or a path below the upload folder as mediaFile() reads it.
     */
    public function mediaImage(string $stored): array
    {
        $stored = trim($stored);
        if ($stored === '') {
            return ['url' => '', 'width' => 0, 'height' => 0];
        }

        if (ctype_digit($stored)) {
            $image = wp_get_attachment_image_src((int) $stored, 'full');

            return \is_array($image)
                ? ['url' => (string) $image[0], 'width' => (int) $image[1], 'height' => (int) $image[2]]
                : ['url' => '', 'width' => 0, 'height' => 0];
        }

        if (preg_match('#^https?://#i', $stored) === 1) {
            return ['url' => $stored, 'width' => 0, 'height' => 0];
        }

        return ['url' => rtrim(wp_get_upload_dir()['baseurl'], '/') . '/' . ltrim($stored, '/'), 'width' => 0, 'height' => 0];
    }

    private static function folder(string $name): string
    {
        return rtrim(wp_get_upload_dir()['basedir'], '/\\') . DIRECTORY_SEPARATOR . $name . DIRECTORY_SEPARATOR;
    }

    private static function url(string $name): string
    {
        return rtrim(wp_get_upload_dir()['baseurl'], '/') . '/' . $name;
    }
}
