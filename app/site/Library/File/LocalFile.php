<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\File;

use Svenbluege\Component\Eventgallery\Site\Library\Common\ImageProcessor;
use Svenbluege\Component\Eventgallery\Site\Library\Common\MediaHelper;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Common\RouteHelper;
use Svenbluege\Component\Eventgallery\Site\Library\Common\ThumbnailName;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Video;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Data\ExifReader;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\NotEnoughMemoryException;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\UnsupportedFileExtensionException;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\SizeSet;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\FolderManager;

defined('ABSPATH') || exit;

class LocalFile extends \Svenbluege\Component\Eventgallery\Site\Library\File\File
{

    public function getImageUrl($width=104,  $height=104, $fullsize=false, $larger=false, $relative=false) {
        if ($fullsize) {
            return $this->createThumbnailUrl(COM_EVENTGALLERY_IMAGE_ORIGINAL_MAX_WIDTH, $relative);
        } else {
            $sizeSet = new SizeSet();
            $width = $sizeSet->getSizeCode($width, $height, $this->getWidth(), $this->getHeight());
            return $this->createThumbnailUrl($width, $relative);
        }
    }

    /**
     * The file itself for a video of a public event; for any other event the video route of the
     * site, which checks the visitor and streams the file, while the protection files of the
     * folder deny the file itself (concepts/downloads-and-sharing.md).
     */
    public function getVideoUrl()
    {
        if (!$this->getFolder()->isPublic()) {
            return $this->getVideoRoute();
        }

        $config = Main::getInstance();
        return Container::paths()->imagesUrl() . '/' . urlencode($this->getFolderName()) . '/' . $this->getFileName() . ($config->getImage()->hasBust()?'?'.$config->getImage()->getBust():'');
    }

    /**
     * @return string the path of the uploaded file
     */
    public function getVideoPath() {
        return $this->getPathToOriginalFile();
    }
    public function getThumbUrl ($width=104, $height=104, $larger=true, $relative=false) {
        $sizeSet = new SizeSet();
        $width = $sizeSet->getSizeCode($width, $height, $this->getWidth(), $this->getHeight());
        return $this->createThumbnailUrl($width, $relative);
    }

    /**
     * increases the hit counter in the database
     */
    public function countHit() {
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__eventgallery_file'))
            ->set($db->quoteName('hits') . ' = (' . $db->quoteName('hits') . ' + 1)')
            ->where($db->quoteName('id') . ' = ' . (int) $this->_file->id);
        $db->setQuery($query);
        $db->execute();
    }

    public function syncFile() {
        $folderpath = Container::paths()->images().$this->getFolderName();
        self::updateMetadata($folderpath.DIRECTORY_SEPARATOR.$this->getFileName(), $this->getFolderName(), $this->getFileName());

        return FolderManager::$SYNC_STATUS_SYNC;
    }

    /**
     * upaded meta information
     * @param $path
     * @param $foldername
     * @param $filename
     */
    public static function updateMetadata($path, $foldername, $filename) {
        $config = Main::getInstance();

        if (!in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), COM_EVENTGALLERY_ALLOWED_FILE_EXTENSIONS)) {
            $extension = pathinfo($filename, PATHINFO_EXTENSION);
            throw new UnsupportedFileExtensionException('Extension ' . json_encode($extension, Quoted::FLAGS) . ' not in in allowed extension list ' . json_encode(join(', ', COM_EVENTGALLERY_ALLOWED_FILE_EXTENSIONS), Quoted::FLAGS));
        }

        $mediaHelper = new MediaHelper();
        $mime = $mediaHelper->getMimeType($path, true);

        if (empty($mime) || !\in_array($mime, COM_EVENTGALLERY_ALLOWED_MIME_TYPES)) {
            throw new UnsupportedFileExtensionException('MimeType ' . json_encode((string) $mime, Quoted::FLAGS) . ' not in in allowed list ' . json_encode(join(', ', COM_EVENTGALLERY_ALLOWED_MIME_TYPES), Quoted::FLAGS));
        }

        /** @noinspection PhpUnusedLocalVariableInspection */
        @list($width, $height, $httpContentType, $attr) = getimagesize($path, $info);

        $type = File::TYPE_IMAGE;
        if (strpos($mime, 'video')>-1) {
            $type = File::TYPE_VIDEO;
            $dimension = Video::getDimension($path);
            $width = $dimension->getWidth();
            $height = $dimension->getHeight();
        }

        $creation_date = "";
        $title = "";
        $caption = "";

        if (isset($info["APP13"]) && function_exists("iptcparse")) {
            $iptc = iptcparse($info["APP13"]);
            if (is_array($iptc)) {
                if (isset($iptc[COM_EVENTGALLERY_IMAGE_METADATA_IPTC_FIELD_TITLE])) {
                    $title = $iptc[COM_EVENTGALLERY_IMAGE_METADATA_IPTC_FIELD_TITLE][0];
                    if (!mb_detect_encoding($title, 'UTF-8', true)) {
                        $title = mb_convert_encoding($title, 'UTF-8', 'ISO-8859-1');
                    }
                }

                if (isset($iptc["2#055"])) {
                    $creation_date = $iptc["2#055"][0];
                    if (isset($iptc["2#060"])) {
                        $creation_date .= $iptc["2#060"][0];
                    }
                }

                if (isset($iptc[COM_EVENTGALLERY_IMAGE_METADATA_IPTC_FIELD_CAPTION])) {
                    $caption = $iptc[COM_EVENTGALLERY_IMAGE_METADATA_IPTC_FIELD_CAPTION][0];
                    if (!mb_detect_encoding($caption, 'UTF-8', true)) {
                        $caption = mb_convert_encoding($caption, 'UTF-8', 'ISO-8859-1');
                    }
                }
            }
        }


        $exif = ExifReader::extract($path);

        if ($config->getImage()->doAutoRotate() && $exif->has90DegreeRotation) {
            $tempWidth = $width;
            $width = $height;
            $height = $tempWidth;
        }

	    if (empty($creation_date)) {
            $creation_date = $exif->creation_date;
        }

        if(empty($creation_date)) {
            // in the time zone PHP runs in, like the date a camera wrote: a time on a clock, without a zone
            $creation_date = (new \DateTimeImmutable())->setTimestamp((int) filectime($path))->format('YmdHis');
        }

        // do some filtering for the content. We do not allow HTML in here.
        $filter = Container::textFilter();
        $title = $filter->plain((string) $title);
        $caption = $filter->plain((string) $caption);
        $creation_date = $filter->plain((string) $creation_date);


        $use_iptc_data = $config->getImage()->doUseIPTCData();
        $override_with_iptc_data = $config->getImage()->doOverwriteWithIPTCData();

        LocalFile::storeMetadata($foldername, $filename, $width, $height, $exif->toJson(), $creation_date, $use_iptc_data, $override_with_iptc_data, $title, $caption, $type);
    }

    static public function storeMetadata($foldername, $filename, $width, $height, $exifJson, $creation_date, $use_iptc_data, $override_with_iptc_data, $iptcTitle, $iptcCaption, $type) {
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);

        $query = $db->getQuery(true);
        $query->update("#__eventgallery_file");
        $query->set("width=:width")->bind(':width', $width);
        $query->set("height=:height")->bind(':height', $height);
        $query->set("exif=:exif")->bind(':exif', $exifJson);
        $query->set("type=:type")->bind(':type', $type);
        $query->where('folder=:foldername')->bind(':foldername', $foldername);
        $query->where('file=:filename')->bind(':filename', $filename);
        $db->setQuery($query);
        $db->execute();

        if (!empty($creation_date)) {
            $query = $db->getQuery(true);
            $query->update("#__eventgallery_file");
            $query->set("creation_date=:creation_date")->bind(':creation_date', $creation_date);
            $query->where('folder=:foldername')->bind(':foldername', $foldername);
            $query->where('file=:filename')->bind(':filename', $filename);
            if ($override_with_iptc_data == false) {
                $query->where("(creation_date='' OR creation_date IS NULL)");
            }
            $db->setQuery($query);
            $db->execute();
        }

        if ($use_iptc_data && !empty($iptcCaption)) {
            $query = $db->getQuery(true);
            $query->update("#__eventgallery_file");
            $query->set("caption=:iptcCaption")->bind(':iptcCaption', $iptcCaption);
            $query->where('folder=:foldername')->bind(':foldername', $foldername);
            $query->where('file=:filename')->bind(':filename', $filename);
            if ($override_with_iptc_data == false) {
                $query->where("(caption='' OR caption IS NULL)");
            }
            $db->setQuery($query);
            $db->execute();
        }

        if ($use_iptc_data && !empty($iptcTitle)) {
            $query = $db->getQuery(true);
            $query->update("#__eventgallery_file");
            $query->set("title=:iptcTitle")->bind(':iptcTitle', $iptcTitle);
            $query->where('folder=:foldername')->bind(':foldername', $foldername);
            $query->where('file=:filename')->bind(':filename', $filename);
            if ($override_with_iptc_data == false) {
                $query->where("(title='' OR title IS NULL)");
            }
            $db->setQuery($query);
            $db->execute();
        }
    }

    /**
     * @return array{sizes: int[], errors: string[]} what was created, and what was not
     */
    public function createThumbnails() {
        $sizeSet = new SizeSet();
        $availableSizes = array_values(array_unique($sizeSet->availableSizes));
        $errors = [];

        try {
            // every size from one decoding of the original (architecture/component.md, "Thumbnails")
            ImageProcessor::createThumbnails($this->getFolderName(), $this->getFileName(), $availableSizes);
        } catch (UnsupportedFileExtensionException $e){
            // this used to be swallowed, so the one screen whose job is making
            // thumbnails could not say which ones it had skipped
            $errors[] = $e->getMessage();
        } catch (NotEnoughMemoryException $e) {
            // said before the image is decoded: running out of memory would end the request
            $errors[] = $e->describe();
        }

        return ['sizes' => $availableSizes, 'errors' => $errors];
    }

    /**
     * Deletes the image file and its thumbnails.
     *
     * The file is the one the row names. Until 7.0.0 the safe name of the name was deleted
     * (SafeName::file()), which is another file for every name the sync takes and an upload
     * would have renamed - a bracket, a comma, an umlaut: the file stayed, the answer was
     * "deleted", and the next sync brought the image back. The same for an event whose folder
     * has such a character. What would lead out of the folder is taken out of both names, as
     * ThumbnailName does it for the thumbnails.
     */
    public function deleteImageFile() {
        $folder = self::withinItsFolder($this->getFolderName());
        if ($folder === '') {
            // no event: the folder of all events is not the folder of one
            return true;
        }
        $file =Container::paths()->images() . $folder . DIRECTORY_SEPARATOR . self::withinItsFolder($this->getFileName());

        // by their exact names: a look through the cache folder per image timed out on a large event
        self::deleteThumbnailsOf($this->getFolderName(), $this->getFileName());

        $disk = Container::disk();

        if (file_exists($file) && !is_dir($file)) {
            if (!$disk->delete($file)) {
                return false;
            }
        }
        return true;
    }

    /** A name without what leads out of its folder: `..`, a slash, a backslash, a null byte. */
    private static function withinItsFolder($name): string
    {
        return str_replace(['..', '/', '\\', "\0"], '', (string) $name);
    }

    /**
     * Deletes the thumbnails of one image of an event, and of no other image: every size of
     * the size set and every size earlier versions made, plain and as the main image, each
     * with its WebP sibling - by their exact names (ThumbnailName::filesOf()), made of the name
     * the row of the image has. It needs no row: the sync calls it for an image whose row it
     * is about to remove (Folder\LocalFolder::syncDirectory()). Until 7.0.0 those thumbnails
     * stayed, and with the thumbnails handed out as files a web server went on serving them.
     */
    public static function deleteThumbnailsOf(string $foldername, string $filename): void
    {
        $disk = Container::disk();

        foreach ((new SizeSet())->getSizesIncludingFormerOnes() as $size) {
            foreach (ThumbnailName::filesOf((int) $size, $filename, $foldername) as $cached) {
                if (is_file($cached)) {
                    $disk->delete($cached);
                }
            }
        }
    }

    public function deleteThumbnails()
    {
        $sizeSet = new SizeSet();
        // with the files of the sizes earlier versions made (1440 until 7.0.0)
        $availableSizes = $sizeSet->getSizesIncludingFormerOnes();
        $disk = Container::disk();

        foreach($availableSizes as $availableSize) {
            // the size as it is: a former size has no size of the set to match
            $image_thumb_file = ThumbnailName::path($availableSize, false, $this->getFileName(), $this->getFolderName(), $this->isMainImage());
            // the thumbnail and the WebP sibling it may have (ThumbnailResponse makes it)
            foreach ([$image_thumb_file, ThumbnailName::webpSibling($image_thumb_file)] as $cached) {
                if (file_exists($cached)) {
                    $disk->delete($cached);
                }
            }
        }
    }

    /**
     * The address of a thumbnail: the file in the folder of the thumbnails, which the web
     * server hands out, or the address of the platform which renders it on demand
     * (Port\PathsInterface::thumbnailRendererUrl()) with the image in its query. The file it
     * is when the site asks for it (the option "Use precalculated thumbs for local images")
     * and on a platform which renders nothing on demand, whatever the option says.
     *
     * The thumbnails of a page, the ladder of sizes, the large image of the lightbox and the
     * image a mail links to all get their address here.
     *
     * @param int $width
     * @param boolean $relative
     * @return string
     */
    protected function createThumbnailUrl($width, $relative)
    {
        $config = Main::getInstance();

        $renderer = $config->getImage()->doUsePrecalculatedThumbnailsForLocalFiles() ? null : Container::paths()->thumbnailRendererUrl((bool) $relative);

        if ($renderer === null) {
            $sizeSet = new SizeSet();
            $saveAsSize = $sizeSet->getMatchingSize($width);
            $image_thumb_file = ThumbnailName::path($saveAsSize, true, $this->getFileName(), $this->getFolderName(), $this->isMainImage());

            // The name of the file as an address carries it: a blank, a comma and a bracket of the
            // name of an image are parts of the name of its thumbnail, and written as they are
            // they ended the address in a `srcset` (a blank, a comma) or in the address itself
            // (`#`, `?`, `%`). Not basename(): it reads a name by the locale of the server.
            $name = substr($image_thumb_file, (int) strrpos(str_replace('\\', '/', $image_thumb_file), '/') + 1);

            // the folder as a part of a path, where a plus is a plus: urlencode() wrote a blank as one
            return Container::paths()->thumbnailsUrl($relative) . '/' . rawurlencode((string) $this->getFolderName()) . '/' . rawurlencode($name) . ($config->getImage()->hasBust()?'?'.$config->getImage()->getBust():'');
        }

        // The folder goes into the query as it is, but for what would end or change its value
        // (`&`, `#`, `+`, `%`, white space - RouteHelper::folderInAQuery()), and the file URL encoded,
        // as in every address so far: no address which worked changes.
        return $renderer . (str_contains($renderer, '?') ? '&' : '?') . "width=" . $width . "&folder=" . RouteHelper::folderInAQuery((string) $this->getFolderName()) . "&file=" . urlencode($this->getFileName()) . ($config->getImage()->hasBust()?'&'.$config->getImage()->getBust():'');
    }

    /**
     * Get the path to the uploaded files in the images folder
     * @return string
     */
    private function getPathToOriginalFile(): string
    {
        $basename = Container::paths()->images() . $this->getFolderName() . DIRECTORY_SEPARATOR;
        $filepath = $basename . $this->getFileName();
        return $filepath;
    }
}
