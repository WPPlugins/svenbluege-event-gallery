<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Administrator\Library\Watermark;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Watermark;

defined('ABSPATH') || exit;

/**
 * The preview of a watermark on the landscape and the portrait sample of the backend: of a saved
 * watermark (View\Watermarkpreview, the list and the form before a change) or of the settings the
 * form posts before a save (WatermarkController::preview()). See
 * documentation_internal/concepts/watermarks.md, "The form".
 */
class WatermarkPreview
{
    const MODES = ['prop', 'fit', 'fill'];

    /**
     * A watermark of the posted settings, for the preview only. Every number is kept to its range;
     * an unknown position or mode falls back to the default; the image is the posted one only when
     * it is a picture inside the image folder of the site, else the stored one.
     *
     * @param array $posted the fields of the form (jform)
     * @param int $id the saved watermark, 0 for a new one
     * @param string $storedImage the image of the saved watermark
     */
    public static function watermarkOf(array $posted, int $id = 0, string $storedImage = ''): Watermark
    {
        $number = static function (string $key, int $min, int $max, int $default) use ($posted): int {
            if (!isset($posted[$key]) || !is_numeric($posted[$key])) {
                return $default;
            }
            return max($min, min($max, (int)round((float)$posted[$key])));
        };

        $position = strtolower((string)($posted['image_position'] ?? ''));
        $mode = (string)($posted['image_mode'] ?? '');

        $image = self::safeImage((string)($posted['image'] ?? ''));
        if ($image === null) {
            $image = $storedImage;
        }

        return new Watermark((object)[
            'id' => $id,
            'name' => '',
            'description' => '',
            'image' => $image,
            'published' => 1,
            'default' => 0,
            'ordering' => 0,
            'image_position' => in_array($position, WatermarkListData::POSITIONS, true) ? $position : 'br',
            'image_mode' => in_array($mode, self::MODES, true) ? $mode : 'prop',
            'image_mode_prop' => $number('image_mode_prop', 1, 100, 20),
            'image_margin_horizontal' => $number('image_margin_horizontal', 0, 100, 0),
            'image_margin_vertical' => $number('image_margin_vertical', 0, 100, 0),
            'image_opacity' => $number('image_opacity', 0, 100, 50),
            // the samples are small: the threshold would hide the watermark on them
            'image_thumbthresholdsize' => 0,
        ]);
    }

    /**
     * The path of a picture (jpg, png, gif) inside the folder the media field of the platform
     * offers (PathsInterface::mediaFolder(): `images` of the site on Joomla), as the media field
     * posts it ("images/logo.png#joomlaImage://..."), or null for anything else. The file is the
     * one mediaFile() reads for the path, and it has to lie below that folder by realpath(), so no
     * `..` and no link leads out of it.
     */
    public static function safeImage(string $value): ?string
    {
        if (trim($value) === '') {
            return null;
        }

        $path = self::pathOf($value);
        if (!preg_match('/\.(jpe?g|png|gif)$/i', $path)) {
            return null;
        }

        $paths = Container::paths();
        $root = realpath($paths->mediaFolder());
        $file = realpath($paths->mediaFile($path));
        if ($root === false || $file === false || !is_file($file) || !str_starts_with($file, rtrim($root, '/\\') . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return ltrim($path, '/');
    }

    /**
     * The path of the image of a watermark: what the media field stored, without what the field
     * adds behind the path. Until 7.0.0 the watermark said this itself (Watermark::getImagePath()),
     * with a class of Joomla.
     */
    public static function imagePathOf(Watermark $watermark): string
    {
        return self::pathOf((string) $watermark->getImage());
    }

    /**
     * A value of the media field without what follows the path: Joomla's field writes what it
     * knows of the image behind a `#`
     * ("images/logo.png#joomlaImage://local-images/logo.png?width=300&height=100"), an older one
     * in the query ("images/logo.png?joomla_image_width=300&joomla_image_height=100"). For what
     * the field writes it is what HTMLHelper::cleanImageURL() answers, as shared code, so the
     * address of a preview keeps its hash (WatermarkListData::previewUrl()).
     */
    private static function pathOf(string $value): string
    {
        return (string) preg_replace('/[#?].*$/s', '', $value);
    }

    /**
     * The sample with the watermark as a JPEG.
     *
     * @param string $orientation landscape or portrait
     */
    public static function render(?Watermark $watermark, string $orientation): string
    {
        $sample = Container::paths()->assetFile('backend/img/watermark-small-'
            . ($orientation === 'portrait' ? 'portrait' : 'landscape') . '.jpg');
        $image = imagecreatefromjpeg($sample);

        if ($watermark !== null) {
            $image = $watermark->addWatermark($image, true);
        }

        ob_start();
        imagejpeg($image);
        return (string)ob_get_clean();
    }
}
