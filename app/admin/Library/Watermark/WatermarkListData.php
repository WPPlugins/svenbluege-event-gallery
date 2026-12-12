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
 * What a row of the watermark list says about its watermark: where it sits and how big it is in
 * words, and the address of its preview. See documentation_internal/concepts/watermarks.md,
 * "The list".
 */
class WatermarkListData
{
    const POSITIONS = ['tl', 'tc', 'tr', 'ml', 'mc', 'mr', 'bl', 'bc', 'br'];

    /**
     * "Bottom right · 20 % of the image width": the position and the size as addWatermark()
     * applies them.
     */
    public static function summary(Watermark $watermark): string
    {
        $translator = Container::translator();
        $position = strtolower((string)$watermark->getImagePosition());
        if (!in_array($position, self::POSITIONS, true)) {
            $position = 'br';
        }

        switch ((string)$watermark->getImageMode()) {
            case 'fit':
                $size = $translator->t('COM_EVENTGALLERY_WATERMARKS_SIZE_FIT');
                break;
            case 'fill':
                $size = $translator->t('COM_EVENTGALLERY_WATERMARKS_SIZE_FILL');
                break;
            default:
                $size = $translator->t('COM_EVENTGALLERY_WATERMARKS_SIZE_PROP', (int)$watermark->getImageModeProportional());
        }

        return $translator->t('COM_EVENTGALLERY_WATERMARK_POSITION_' . strtoupper($position)) . ' · ' . $size;
    }

    /**
     * The landscape sample with the watermark (View\Watermarkpreview). The settings go into the
     * address, so that a browser asks again after a change instead of showing its cached picture.
     */
    public static function previewUrl(Watermark $watermark): string
    {
        $version = substr(md5(implode('|', [
            WatermarkPreview::imagePathOf($watermark), $watermark->getImagePosition(), $watermark->getImageOpacity(),
            $watermark->getImageMode(), $watermark->getImageModeProportional(),
            $watermark->getImageMarginHorizontal(), $watermark->getImageMarginVertical(),
        ])), 0, 8);

        return Container::urlBuilder()->url('index.php?option=com_eventgallery&view=watermarkpreview&mode=landscape&id=' . (int)$watermark->getId() . '&v=' . $version, false);
    }
}
