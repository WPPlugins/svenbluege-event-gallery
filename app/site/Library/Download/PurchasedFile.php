<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Download;

use Svenbluege\Component\Eventgallery\Site\Library\Common\ImageProcessor;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;

defined('ABSPATH') || exit;

/**
 * What a buyer gets for a line item: for a digital format the original, resized to the size of
 * the format and with its watermark when the format has one, the ICC profile kept; for a print
 * the original, the file the lab prints from. One rendering for every storage; until 7.0.0 the
 * download controller had three copies of it and the ZIP of the backend a fourth without the
 * format.
 */
final class PurchasedFile
{
    /**
     * The size of a format is the text of the lab list for a print ("13x18") and the longest
     * edge in pixels for a digital format, 0 for the original: only a plain number is read as
     * pixels. Until the review of #1894 "13x18" was read as 13 pixels, and the ZIP of the
     * backend held a thumbnail of 13 pixels for every print.
     *
     * @param LocalCopy $original the original of the file (FileSource::fetchOriginal())
     * @param ImageLineitem $lineitem the line item with the format
     * @return LocalCopy the file to hand out: the original itself, or a temporary rendering
     */
    public static function render(LocalCopy $original, ImageLineitem $lineitem): LocalCopy
    {
        $imageType = $lineitem->getImageType();
        $file = $lineitem->getFile();

        if ($imageType === null || !$imageType->isDigital() || $file === null || !$file->isImage()) {
            return $original;
        }

        $sizeText = trim((string) $imageType->getSize());
        $size = ctype_digit($sizeText) ? (int) $sizeText : 0;
        $watermark = $imageType->getWatermark();

        if ($size <= 0 && $watermark === null) {
            return $original;
        }

        // the rendering goes into a file of its own with the extension: the empty one tempnam()
        // made goes, as in ImageProcessor::sourceImageOf() (until the review of #1894 every
        // rendering left it in the tmp folder)
        $extension = pathinfo($file->getFileName(), PATHINFO_EXTENSION);
        $base = tempnam(Container::paths()->temporary(), 'eg');
        if (is_file($base)) {
            Container::disk()->delete($base);
        }
        $target = $base . '.' . ($extension !== '' ? $extension : 'jpg');

        $processor = new ImageProcessor();
        $processor->loadImage($original->path);
        $processor->setTargetImageSize($size > 0 ? $size : $file->getWidth(), -1, false);
        $processor->processImage(Main::getInstance()->getImage()->doAutoRotate(), $watermark !== null, $watermark, false, false, null);
        $processor->saveThumbnail($target, 90);
        $processor->copyICCProfile($original->path, $target);

        return LocalCopy::temporary($target);
    }
}
