<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Common;
use Svenbluege\Component\Eventgallery\Site\Library\Common\JpegExif;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\ThumbnailBusyException;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\TranslatedException;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\UnsupportedFileExtensionException;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\WatermarkFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ImageMemory;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\SizeCalculator;
use Svenbluege\Component\Eventgallery\Site\Library\Watermark;

defined('ABSPATH') || exit;

/**
 * provides the ability to create thumbnails of an image file
 *
 * Class ImageProcessor
 */
class ImageProcessor
{
    private static $jpeg_orientation_translation = Array(
        0 => 0,
        1 => 0,
        2 => 0,
        3 => 180,
        4 => 0,
        5 => 0,
        6 => -90,
        7 => 0,
        8 => 90
    );

    private ?string $exifPayload = null;
    private ?int $orientation = null;

    private $fileExtention_of_the_source_file;

    private $im_original;
    private $im_thumbnail;
    private $width;
    private $height;
    private $orig_width;
    private $orig_height;
    private $orig_ratio;

    /**
     * The colour profile read by copyICCProfile(), and the file it was read from: a thumbnail run
     * reads it once for all its sizes.
     */
    private ?string $iccProfile = null;
    private ?string $iccProfileSource = null;

    /**
     * In a thumbnail run (processAndSaveSizes()), a size is resampled from the working copy of
     * the largest size instead of the original when the largest size is at least this many
     * times as large: with the size set from 512 down. The copy of the large image is softer
     * than the original by a part of a pixel, which a size of a third of it and less does not
     * show - measured on photos of 17 and 24 megapixels, such a size keeps 94 % and more of its
     * fine detail (512: 94 to 95 %, 320: 97 to 99 %, 160: 99 %), while 720 from the 1600 px copy
     * kept 89 to 92 % and 1024 80 to 88 %, visibly softer
     * (decisions/thumbnails.md).
     */
    const RESAMPLE_FROM_LARGEST = 3;

    /**
     * How many originals loadImage() decoded in this request. A thumbnail run decodes the
     * original of an image once, whatever the number of sizes; the tests count with it.
     */
    private static int $decodedOriginals = 0;

    /** how long a request waits at the render gate for a size nobody made yet (RenderGate) */
    public const RENDER_WAIT_MS = 3000;

    /**
     * how long a request waits for another request which renders the same thumbnail
     * (RenderGate::forThumbnail()); then it sends that file, or answers 503
     */
    public const THUMBNAIL_WAIT_MS = 15000;

    public static function decodedOriginals(): int
    {
        return self::$decodedOriginals;
    }

    /**
     * loads the image data from the given image file
     *
     * @param $filename
     */
    public function loadImage($filename) {
        $ext = pathinfo($filename, PATHINFO_EXTENSION);

        if (!file_exists($filename)) {
            throw new TranslatedException('COM_EVENTGALLERY_EVENT_FILE_NOT_FOUND', 404);
        }

        // Before anything is decoded: a request which runs out of memory in the middle ends with a
        // fatal error of PHP, and nobody learns why the image has no thumbnails. A request
        // without a limit gets one first, so that it cannot take the memory of the whole host.
        ImageMemory::capUnlimited();
        ImageMemory::check($filename);

        $mediaHelper = new MediaHelper();
        $mime = $mediaHelper->getMimeType($filename, true);

        switch ($mime) {
            case 'image/jpeg': $ext = 'jpg'; break;
            case 'image/png': $ext = 'png'; break;
            case 'image/gif': $ext = 'gif'; break;
            case 'image/webp': $ext = 'webp'; break;
            case 'video/mp4': $ext = 'mp4'; break;
        }

        if (strtolower($ext) == "gif") {
            if (!$im_original = imagecreatefromgif($filename)) {
                throw new TranslatedException('COM_EVENTGALLERY_EVENT_FILE_NOT_FOUND', 404);
            }
        } else if(strtolower($ext) == "jpg" || strtolower($ext) == "jpeg") {

            $this->exifPayload = JpegExif::read($filename);
            $this->orientation = $this->exifPayload !== null ? JpegExif::readOrientation($this->exifPayload) : null;

            if (!$im_original = imagecreatefromjpeg($filename)) {
                throw new TranslatedException('COM_EVENTGALLERY_EVENT_FILE_NOT_FOUND', 404);
            }

        } else if(strtolower($ext) == "png") {
            if (!$im_original = imagecreatefrompng($filename)) {
                throw new TranslatedException('COM_EVENTGALLERY_EVENT_FILE_NOT_FOUND', 404);
            }
        } else if (strtolower($ext) == "webp") {
            if (!$im_original = imagecreatefromwebp($filename)) {
                throw new TranslatedException('COM_EVENTGALLERY_EVENT_FILE_NOT_FOUND', 404);
            }
        }

        else {
            throw UnsupportedFileExtensionException::translated('COM_EVENTGALLERY_EVENT_FILEEXTENSION_NOT_SUPPORTED');
        }



        $this->im_original = $im_original;
        self::$decodedOriginals++;


        $this->orig_width = imagesx($this->im_original);
        $this->orig_height = imagesy($this->im_original);
        $this->orig_ratio = $this->orig_width / $this->orig_height;
        $this->fileExtention_of_the_source_file = $ext;

    }

    /**
     * initializes the size calculation
     * throws an exception if the image was not loaded before.
     *
     * @param int $width
     * @param int $height
     * @throws Exception
     */
    public function setTargetImageSize($width = -1, $height = -1, $doFindMatingSize = true) {

        if ($this->im_original == null) {
            throw new \Exception('Can\'t set the target image size. The image needs to be loaded first');
        }

        if ($height > $width) {
            $width = $height;
        }

        $sizeCalc = new SizeCalculator($this->orig_width, $this->orig_height, (int)$width, $doFindMatingSize);
        $this->height = $sizeCalc->getHeight();
        $this->width = $sizeCalc->getWidth();

        //adjust height to not enlarge images
        if ($this->width > $this->orig_width) {
            $this->width = $this->orig_width;
        }

        if ($this->height > $this->orig_height) {
            $this->height = $this->orig_height;
        }

        $canvasWidth = $this->width;
        $canvasHeight = ceil($this->width / $this->orig_ratio);

        if ($canvasHeight > $this->height) {
            $canvasHeight = $this->height;
            $canvasWidth = ceil($this->height * $this->orig_ratio);
        }

        $this->width = $canvasWidth;
        $this->height = $canvasHeight;


    }

    /**
     * Performs the image transformations
     *  - resizing
     *  - rotation
     *  - sharping
     *  - watermarking
     *
     * @param $doAutorotate
     * @param $doWatermarking
     * @param $watermark
     * @param $doSharping
     * @param $doSharpingForOriginalImage
     * @param $sharpenMatrix
     */
    public function processImage($doAutorotate, $doWatermarking, $watermark, $doSharping, $doSharpingForOriginalImage, $sharpenMatrix)
    {
        $this->resize();

        if ($doAutorotate == true) {
            $this->doAutoRotate();
        }

        // do sharpen the image if it's allowed and we're not dealing with an original sized image where we don't allow sharping.
        if ($doSharping && !($this->isOriginalSize() && !$doSharpingForOriginalImage)) {
            $this->addSharpening($sharpenMatrix);
        }

        if ($doWatermarking) {
            $this->addWatermark($watermark);
        }
    }

    /**
     * Makes several sizes of the loaded image and saves each to its files: the work of a
     * thumbnail run, from one decoding of the original. Each file is the one
     * setTargetImageSize(), processImage(), saveThumbnail() and copyICCProfile() make for its
     * size alone, or for a small size one which looks like it (ThumbnailRunTest):
     *
     * - the steps are the distinct sizes (several sizes give the same file when the image is
     *   smaller than them), largest first;
     * - a working copy per step, plain - neither turned, sharpened nor watermarked: a large size
     *   is resampled from the original, as processImage() does, and a size which the largest step
     *   is at least RESAMPLE_FROM_LARGEST times as large as from the working copy of the largest
     *   step, which costs a fraction; then the original is let go;
     * - each output is turned, sharpened and watermarked as processImage() does, once, and
     *   saved to its files; nothing is laid on top of what another size got.
     *
     * The memory holds the original and the working copies (12 MB for the six sizes of the size
     * set) at most, less than the original, a thumbnail and its copies for the sharpening and the
     * saving of one size alone. The original is gone afterwards; load it again for another run.
     *
     * @param array<int, string> $filesBySize the size => the file it is saved to
     * @param bool $doFindMatchingSize whether a size is matched to the size set, as in setTargetImageSize()
     * @param string $sourceFileName the file the image was loaded from, for its colour profile
     */
    public function processAndSaveSizes(array $filesBySize, $doFindMatchingSize, $doAutorotate, $doWatermarking, $watermark, $doSharping, $doSharpingForOriginalImage, $sharpenMatrix, int $imageQuality, string $sourceFileName): void
    {
        $steps = [];
        foreach ($filesBySize as $size => $filename) {
            $this->setTargetImageSize($size, -1, $doFindMatchingSize);
            $canvas = $this->width . 'x' . $this->height;
            $steps[$canvas]['width'] = (int) $this->width;
            $steps[$canvas]['height'] = (int) $this->height;
            $steps[$canvas]['files'][] = $filename;
        }
        $steps = array_values($steps);
        usort($steps, static fn ($a, $b) => $b['width'] * $b['height'] <=> $a['width'] * $a['height']);

        $working = [];
        foreach ($steps as $i => $step) {
            if ($i > 0 && max($steps[0]['width'], $steps[0]['height']) >= self::RESAMPLE_FROM_LARGEST * max($step['width'], $step['height'])) {
                // drawn into the rectangle the original would be drawn into: the same geometry
                $working[$i] = $this->resample($working[0], $step['width'], $step['height'], $this->orig_width, $this->orig_height);
                continue;
            }
            $this->width = $step['width'];
            $this->height = $step['height'];
            $this->resize();
            $working[$i] = $this->im_thumbnail;
        }
        $this->im_original = null;

        // the turn the EXIF data asks for, read once: the first turn marks the data as upright
        $degree = $doAutorotate == true ? $this->autoRotation() : 0;

        foreach ($steps as $i => $step) {
            $this->width = $step['width'];
            $this->height = $step['height'];
            $this->im_thumbnail = $working[$i];
            $working[$i] = null;
            $this->rotate($degree);
            if ($doSharping && !($this->isOriginalSize() && !$doSharpingForOriginalImage)) {
                $this->addSharpening($sharpenMatrix);
            }
            if ($doWatermarking) {
                $this->addWatermark($watermark);
            }
            foreach ($step['files'] as $filename) {
                $this->saveThumbnailWithProfile($filename, $imageQuality, $sourceFileName);
            }
        }

        $this->im_thumbnail = null;
    }

    /**
     * adds a watermark to the current image
     *
     * @param $watermark Watermark
     */
    private function addWatermark($watermark) {
        if (null != $watermark && $watermark->isPublished()) {
            $watermark->addWatermark($this->im_thumbnail);
        }
    }

    /**
     * Applies the sharpening matrix to the image
     *
     * @param String $sharpeningMatrix a JSON string containing the 3x3 matrix
     */
    private function addSharpening($sharpeningMatrix) {

        // configure the sharpening
        $stringSharpenMatrix = $sharpeningMatrix;

        $sharpenMatrix = json_decode($stringSharpenMatrix??'');
        if (empty($sharpenMatrix) || count($sharpenMatrix)!=3) {
            $sharpenMatrix = array(
                array(-1,-1,-1),
                array(-1,16,-1),
                array(-1,-1,-1)
            );
        }

        $divisor = array_sum(array_map('array_sum', $sharpenMatrix));
        $offset = 0;

        if (function_exists('imageconvolution'))
        {
            imageconvolution($this->im_thumbnail, $sharpenMatrix, $divisor, $offset);

        }
    }

    /**
     * performs the auto rotation of an image based in the exif orientation data.
     */
    private function doAutoRotate() {
        $this->rotate($this->autoRotation());
    }

    /**
     * @return int the turn the EXIF orientation asks for, in degrees; 0 for none
     */
    private function autoRotation(): int {
        if ($this->orientation === null) {
            return 0;
        }

        return self::$jpeg_orientation_translation[$this->orientation] ?? 0;
    }

    /**
     * Turns the current thumbnail and marks the EXIF data, which every saved size carries, as
     * upright.
     *
     * @param int $degree
     */
    private function rotate(int $degree) {
        if ($degree === 0) {
            return;
        }

        $this->im_thumbnail = imagerotate($this->im_thumbnail, $degree, 0);
        $this->orientation = 1;
    }

    /**
     * performs the resizing of the original image and creates the thumbnail image.
     */
    private function resize() {

        if ($this->isOriginalSize()) {
            $this->im_thumbnail = $this->im_original;
            return;
        }

        $this->im_thumbnail = $this->resample($this->im_original, (int) $this->width, (int) $this->height);
    }

    /**
     * Resamples an image into a new one of the given size, centred on white.
     *
     * The rectangle the image is drawn into is worked out from the size of the original, which
     * rounds it to whole pixels and may let it stand over the edge by one: an image which is a
     * smaller copy of the original - a working copy of a thumbnail run - is drawn into the same
     * rectangle as the original itself would be, so the thumbnail has the same geometry.
     *
     * @param \GdImage $source
     * @param int $width
     * @param int $height
     * @param int|null $originalWidth the size of the original in the orientation of $source; null: $source is the original
     * @param int|null $originalHeight
     * @return \GdImage
     */
    private function resample($source, int $width, int $height, ?int $originalWidth = null, ?int $originalHeight = null) {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $originalWidth = $originalWidth ?? $sourceWidth;
        $originalHeight = $originalHeight ?? $sourceHeight;

        $im_output = imagecreatetruecolor($width, $height);

        // set background to white
        $white = imagecolorallocate($im_output, 255, 255, 255);
        imagefill($im_output, 0, 0, $white);

        $resize_faktor = $originalHeight / $height;
        $new_height = $height;
        $new_width = $originalWidth / $resize_faktor;

        if ($new_width < $width) {
            $resize_faktor = $originalWidth / $width;
            $new_width = $width;
            $new_height = $originalHeight / $resize_faktor;
        }

        imagecopyresampled($im_output, $source,
	        (int)(($width/2)-($new_width/2)),
            (int)(($height/2)-($new_height/2)),
            0,0,
	        (int)$new_width, (int)$new_height,$sourceWidth,$sourceHeight);

        return $im_output;
    }

    /**
     * saves a thumbnail as JPEG file to the disk
     *
     * @param string $filename
     * @param int $image_quality the jpeg quality setting (0-100)
     */
    public function saveThumbnail($filename, $image_quality) {

        self::makeFolders(dirname($filename));

        Security::reconcileImageCacheProtection();

        $ext = $this->fileExtention_of_the_source_file;

        if (strtolower($ext) == 'jpg' || strtolower($ext) == 'jpeg') {
            $writeSuccess = $this->saveThumbnailAsJPEG($image_quality, $filename);
        } else {
            imagepalettetotruecolor($this->im_thumbnail);
            $writeSuccess = imagewebp($this->im_thumbnail, $filename, $image_quality);
        }

        if (!$writeSuccess) {
            throw new TranslatedException('COM_EVENTGALLERY_EVENT_CACHEFILE_NOT_FOUND');
        }
    }

    /**
     * Makes a folder which is missing, and the folders above it which are: from the top, one
     * at a time, as the disk of the platform makes a folder (Port\DiskInterface::makeFolder()).
     * The folder of the thumbnails of an event is the second of two when the cache has none yet.
     */
    private static function makeFolders(string $dir): void
    {
        $missing = [];
        while (!is_dir($dir) && dirname($dir) !== $dir) {
            $missing[] = $dir;
            $dir = dirname($dir);
        }

        foreach (array_reverse($missing) as $folder) {
            Container::disk()->makeFolder($folder);
        }
    }

    /**
     * Saves the thumbnail with the colour profile of the source (saveThumbnail(),
     * copyICCProfile()) under a name of its own in the folder of $filename and moves it into
     * place in one step, so a request which reads the file meanwhile - helpers/image.php, a
     * second rendering of the same size - gets the old file or none, never a half written one.
     * Until 7.0.0 the file was written in place, and the profile was written into it once more.
     */
    private function saveThumbnailWithProfile(string $filename, int $imageQuality, string $sourceFileName): void
    {
        $temporary = $filename . '.' . bin2hex(random_bytes(4)) . '.tmp';
        try {
            $this->saveThumbnail($temporary, $imageQuality);
            $this->copyICCProfile($sourceFileName, $temporary);
            // a Windows server may refuse to replace a file another request has open; copy() writes into it
            if (!@Container::disk()->move($temporary, $filename) && !@copy($temporary, $filename)) {
                throw new TranslatedException('COM_EVENTGALLERY_EVENT_CACHEFILE_NOT_FOUND');
            }
        } finally {
            if (is_file($temporary)) {
                @Container::disk()->delete($temporary);
            }
        }
    }

    /**
     * Copies the colour profile of the source file into the target file (JpegIccProfile). A
     * source without a profile, or one which is no JPEG file, leaves the target as it is.
     *
     * @param $sourceFileName
     * @param $targetFileName
     */
    public function copyICCProfile($sourceFileName, $targetFileName) {
        $ext = strtolower(pathinfo($sourceFileName, PATHINFO_EXTENSION));

        if ($ext == 'jpg' || $ext == 'jpeg') {
            // read once per source, for all the sizes of a thumbnail run
            if ($this->iccProfileSource !== $sourceFileName) {
                $this->iccProfile = JpegIccProfile::read($sourceFileName);
                $this->iccProfileSource = $sourceFileName;
            }
            if ($this->iccProfile !== null) {
                JpegIccProfile::write($targetFileName, $this->iccProfile);
            }
        }
    }

    /**
     * checks if the desired thumbnail size equals the original image size
     *
     * @return bool
     */
    private function isOriginalSize() {
        $isOriginalSize = false;
        if ($this->height == $this->orig_height && $this->width == $this->orig_width) {
            $isOriginalSize = true;
        }

        return $isOriginalSize;
    }

    /**
     * The file a thumbnail has in the cache: ThumbnailName::path(), which code that only has
     * to know where a thumbnail is asks itself, without loading this class.
     */
    public static function calculateCacheThumbnailName($width, $doFindMatingSize, $filename, $foldername, $isMainImage) {
        return ThumbnailName::path($width, $doFindMatingSize, $filename, $foldername, $isMainImage);
    }

    /**
     * This method calculates the image
     *
     * @param $folder
     * @param $file
     * @param $width
     * @param $doFindMatingSize defined if we try to find a size in the list of possible images sized
     * @param $doWatermarking
     * @param $watermark Watermark
     * @param $doSharping
     * @param $forceThumbnailCreation
     *
     * @return string the name of the thumbnail file.
     *
     * @throws ThumbnailBusyException when another request still renders this thumbnail after
     *                                the wait; $forceThumbnailCreation renders without the wait
     */
    public static function createThumbnail($folder, $file, $width = -1, $doFindMatingSize = true, $doWatermarking = true, $watermark = null, $doSharping = true, $forceThumbnailCreation = false)
    {


        $config = \Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main::getInstance();

        /**
         * @var FileFactory $fileFactory
         */
        $fileFactory = FileFactory::getInstance();
        $fileObject = $fileFactory->getFile($folder, $file);


        $image_thumb_file = ImageProcessor::calculateCacheThumbnailName($width, $doFindMatingSize, $file, $folder, $fileObject->isMainImage());

        if ($forceThumbnailCreation || !file_exists($image_thumb_file)) {

            // one rendering per thumbnail: a second request for the same size waits for the
            // first one and sends its file, before it takes the gate of the site or makes the
            // still of a video (RenderGate::forThumbnail())
            $own = null;
            if (!$forceThumbnailCreation) {
                self::makeFolders(\dirname($image_thumb_file));
                $own = RenderGate::forThumbnail($image_thumb_file, self::THUMBNAIL_WAIT_MS);
                if ($own === null || file_exists($image_thumb_file)) {
                    $own?->leave();
                    if (!file_exists($image_thumb_file)) {
                        // made before it is thrown: Plugin Check reads the arguments of a `throw new` as output
                        $busy = new ThumbnailBusyException($image_thumb_file);
                        throw $busy;
                    }

                    return $image_thumb_file;
                }
            }

            try {
                if ($watermark == null) {
                    [$doWatermarking, $watermark] = self::watermarkOf($fileObject, $config, $doWatermarking);
                }

                $image_file = self::sourceImageOf($fileObject, $folder, $file);

                // one rendering at a time per site; after the wait the request renders anyway,
                // because nothing else can show this size (RenderGate)
                $gate = RenderGate::enter(self::RENDER_WAIT_MS, \dirname(\dirname($image_thumb_file)));
                try {
                    $image_thumb_file = self::createThumbnailToFile($image_file, $image_thumb_file  , $config, $width, $doWatermarking, $watermark, $doSharping && $config->getImage()->doUseSharpening(), $doFindMatingSize);
                } finally {
                    $gate?->leave();
                    if ($fileObject->isVideo() && is_file($image_file)) {
                        Container::disk()->delete($image_file);
                    }
                }
            } finally {
                // after the move of the thumbnail into place, so the next one finds it
                $own?->leave();
            }
        }

        gc_collect_cycles();

        return $image_thumb_file;
    }

    /**
     * Makes the thumbnails of a local image in the given sizes into the cache, from one decoding
     * of the original (processAndSaveSizes()), with the watermark and the sharpening
     * createThumbnail() gives each size: the thumbnail run of a local image
     * (LocalFile::createThumbnails()). Every size is made again, whether it is cached or not.
     *
     * @param string $folder
     * @param string $file
     * @param int[] $sizes sizes of the size set
     *
     * @return array<int, string> the size => the file of the thumbnail
     */
    public static function createThumbnails($folder, $file, array $sizes): array
    {
        $config = Main::getInstance();
        $fileObject = FileFactory::getInstance()->getFile($folder, $file);

        $targets = [];
        foreach ($sizes as $size) {
            $targets[$size] = self::calculateCacheThumbnailName($size, true, $file, $folder, $fileObject->isMainImage());
        }

        [$doWatermarking, $watermark] = self::watermarkOf($fileObject, $config, true);
        $image_file = self::sourceImageOf($fileObject, $folder, $file);

        try {
            $thumbnails = self::createThumbnailsToFiles($image_file, $targets, $config, $doWatermarking, $watermark, $config->getImage()->doUseSharpening(), true);
        } finally {
            if ($fileObject->isVideo() && is_file($image_file)) {
                Container::disk()->delete($image_file);
            }
        }

        // the WebP siblings as well, so that the first page view renders nothing (issue #2695)
        $quality = $config->getImage()->getWebpQuality();
        if (ThumbnailResponse::canMakeWebp($quality)) {
            foreach ($thumbnails as $thumbnail) {
                ThumbnailResponse::makeWebpSibling($thumbnail, (int) $quality);
            }
        }

        gc_collect_cycles();

        return $thumbnails;
    }

    /**
     * The watermark the thumbnails of an image get: the one of its event, else the default
     * watermark; a main image gets it only while the option says so. The one place which
     * decides this for the local thumbnails and for the sizes of an S3 image
     * (S3File::createThumbnails()).
     *
     * @return array{0: bool, 1: ?Watermark} whether to lay a watermark on, and which one
     */
    public static function watermarkOf($fileObject, Main $config, bool $doWatermarking): array
    {
        $watermark = $fileObject->getFolder()->getWatermark();

        if ($fileObject->isMainImage()) {
            $doWatermarking = $doWatermarking && $config->getImage()->doUseWatermarkForMainImages();
        }

        // load default watermark
        if (null == $watermark || !$watermark->isPublished()) {
            /**
             * @var WatermarkFactory $watermarkFactory
             * @var Watermark $watermark
             */
            $watermarkFactory = WatermarkFactory::getInstance();
            $watermark = $watermarkFactory->getDefaultWatermark();
        }

        return [$doWatermarking, $watermark];
    }

    /**
     * The file the thumbnails of a local image are made from: the image, or for a video a still
     * of it in a temporary file, which the caller removes.
     */
    private static function sourceImageOf($fileObject, $folder, $file): string
    {
        $image_file = Container::paths()->images() . $folder . DIRECTORY_SEPARATOR . $file;

        if (!$fileObject->isVideo()) {
            return $image_file;
        }

        // in the temporary folder of the platform, which a host may have put elsewhere than the one of the system
        $tempFileName = tempnam(Container::paths()->temporary(), 'eg');
        // the still goes into a file of its own with the extension: the empty one tempnam() made goes
        if (is_file($tempFileName)) {
            Container::disk()->delete($tempFileName);
        }
        $tempFileName .= '.jpg';
        Video::extractImage($fileObject, $image_file, $tempFileName);

        return $tempFileName;
    }

    /**
     * Makes several sizes of one image file from one decoding of it (processAndSaveSizes()): the
     * thumbnail run of a local image (createThumbnails()) and of an S3 image
     * (S3File::createThumbnails()). Each file looks like the one createThumbnailToFile() makes
     * for its size.
     *
     * @param string $sourceImageFileName
     * @param array<int, string|null> $targetFilenamesBySize the size => the file to write it to;
     *                                                       null: a temporary file, which the caller removes
     *
     * @return array<int, string> the size => the file written
     */
    public static function createThumbnailsToFiles(string $sourceImageFileName, array $targetFilenamesBySize, Main $config, bool $doWatermarking, ?Watermark $watermark, bool $doSharping, bool $doFindMatchingSize = true): array
    {
        $imageProcessor = new ImageProcessor();
        $imageProcessor->loadImage($sourceImageFileName);

        $files = [];
        $temporaryFiles = [];
        foreach ($targetFilenamesBySize as $size => $targetFilename) {
            if (empty($targetFilename)) {
                $targetFilename = tempnam(sys_get_temp_dir(), 'eg_');
                $temporaryFiles[] = $targetFilename;
            }
            $files[$size] = $targetFilename;
        }

        try {
            $imageProcessor->processAndSaveSizes(
                $files,
                $doFindMatchingSize,
                $config->getImage()->doAutoRotate(),
                $doWatermarking,
                $watermark,
                $doSharping && $config->getImage()->doUseSharpening(),
                $config->getImage()->doUseSharpeningForOriginalSizes(),
                $config->getImage()->getImageSharpenMatrix(),
                $config->getImage()->getImageQuality(),
                $sourceImageFileName
            );
        } catch (\Throwable $e) {
            foreach ($temporaryFiles as $temporaryFile) {
                if (is_file($temporaryFile)) {
                    Container::disk()->delete($temporaryFile);
                }
            }
            throw $e;
        }

        return $files;
    }

    public static function createThumbnailToFile(string $sourceImageFileName, $targetFilename, Main $config, int $size, bool $doWatermarking, ?Watermark $watermark, bool $doSharping, $doFindMatchingSize = true): string|false
    {
        $imageProcessor = new ImageProcessor();
        $imageProcessor->loadImage($sourceImageFileName);

        $imageThumbnailFileName = empty($targetFilename) ? tempnam(sys_get_temp_dir(), 'eg_') : $targetFilename;

        $imageProcessor->setTargetImageSize($size, -1, $doFindMatchingSize);
        $imageProcessor->processImage(
            $config->getImage()->doAutoRotate(),
            $doWatermarking,
            $watermark,
            $doSharping && $config->getImage()->doUseSharpening(),
            $config->getImage()->doUseSharpeningForOriginalSizes(),
            $config->getImage()->getImageSharpenMatrix()
        );
        $imageProcessor->saveThumbnailWithProfile($imageThumbnailFileName, $config->getImage()->getImageQuality(), $sourceImageFileName);

        return $imageThumbnailFileName;
    }

    /**
     * This method calculates the image and delivers it to the client.
     *
     * @param $folder
     * @param $file
     * @param $width
     * @param $doFindMatingSize defined if we try to find a size in the list of possible images sized
     * @param $doCache
     * @param $doWatermarking
     * @param $watermark Watermark
     * @param $doSharping
     * @param bool $public whether a shared cache may keep the thumbnail for every visitor
     *                     (ImageAccess::isPublicThumbnail()); private unless the caller says so
     * @param array $server what the browser says about the copy it holds and the kinds of image it
     *                      takes (ThumbnailResponse::prepare()), as the platform read it
     *
     */
    public static function renderThumbnail($folder, $file, $width = -1, $doFindMatingSize = true, $doCache = true, $doWatermarking = true, $watermark = null, $doSharping = true, bool $public = false, array $server = []) {

        $image_thumb_file = self::createThumbnail($folder, $file, $width, $doFindMatingSize, $doWatermarking, $watermark, $doSharping);

        // the same answer as helpers/image.php gives for a thumbnail in the cache: the headers
        // a browser needs to keep it, as WebP when the browser accepts it, public only for a
        // thumbnail of a public event
        $config = Main::getInstance();
        $response = ThumbnailResponse::prepare(
            $image_thumb_file,
            $server,
            $doCache ? $config->getImage()->getWebpQuality() : null,
            $public
        );
        if ($response === null) {
            throw new TranslatedException('COM_EVENTGALLERY_EVENT_CACHEFILE_NOT_FOUND');
        }
        $response->send();

        if (!$doCache) {
            Container::disk()->delete($image_thumb_file);
        }
    }

    /**
     * @param int $image_quality
     * @param string $filename
     * @return bool
     */
    private function saveThumbnailAsJPEG(int $image_quality, string $filename): bool
    {
        $writeSuccess = imagejpeg($this->im_thumbnail, $filename, $image_quality);
        if ($writeSuccess && $this->exifPayload !== null) {
            $preparedExif = JpegExif::prepareThumbnailExif($this->exifPayload, $this->orientation ?? 1);
            JpegExif::write($filename, $preparedExif);
        }
        return $writeSuccess;
    }

}
