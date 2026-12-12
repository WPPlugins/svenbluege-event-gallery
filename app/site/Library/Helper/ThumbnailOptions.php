<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

defined('ABSPATH') || exit;

/**
 * What a list layout tells File::getThumbnailTag() about the thumbnails it prints: the sizes
 * attribute of the layout, which thumbnails load eagerly and where an image stands in its
 * event (for the alt text). One place for the numbers every thumbnail snippet needs, so a
 * layout and its override read the same ones (concepts/frontend-design.md, "Images"). A
 * snippet asks its view context: $this->thumbnailOptions($index, $options), which knows the
 * paging and the entries of the page.
 *
 * The sizes attributes start with "auto": a browser which knows it takes the width it draws
 * a lazy image in; the list after it is the estimate for an eager image and for a browser
 * without "auto", written from the tile minimum of the layout (components/tile.less): how
 * wide a tile is on a phone, on a tablet and at most on a desktop. The justified rows of the
 * image lists have an estimate per image (rows()).
 */
final class ThumbnailOptions
{
    /** the grid and the squares of an event, the thumbnails of a module: clamp(8.5rem, 22cqi, 16rem), two on a phone, four on a tablet */
    const SIZES_GRID = 'auto, (max-width: 36em) 50vw, (max-width: 64em) 25vw, 18rem';

    /** the tiles of an event with a text below: clamp(12.5rem, 22cqi, 16rem), one on a phone, three on a tablet */
    const SIZES_TILES = 'auto, (max-width: 36em) 100vw, (max-width: 64em) 33vw, 18rem';

    /** the cards of the events and the categories: clamp(12.5rem, 26cqi, 20rem), one on a phone, three on a tablet */
    const SIZES_CARDS = 'auto, (max-width: 36em) 100vw, (max-width: 64em) 33vw, 22rem';

    /**
     * the small square tiles of the subcategories: clamp(6rem, 15cqi, 12rem), three on a phone, six
     * on a tablet and beside the sidebar of a desktop; the widths are those of the square times 1.5,
     * because a landscape photo is cropped to it and fills its height
     */
    const SIZES_SUBCATEGORIES = 'auto, (max-width: 36em) 50vw, (max-width: 64em) 25vw, 18rem';

    /** the one image of the single image page: as wide as the page */
    const SIZES_PAGE = '100vw';

    /**
     * How many thumbnails of a page load eagerly: the first row of the widest layout, which
     * holds the image the browser paints as the largest content (LCP). Everything after it
     * loads when it comes near the viewport. Only the first of them asks for a high fetch
     * priority (the option priority): six of them were sent before the deferred scripts of the
     * page on a connection of HTTP/1.1, which held back DOMContentLoaded by seconds on a slow
     * phone (the review of #1894).
     */
    const EAGER = 6;

    /**
     * The list the server lays the justified rows out for, in CSS pixels: the main column of
     * Cassiopeia beside a sidebar at its full width (a container of 1320 px). The gap is the one
     * of imagelist.less (--eg-gap, .5rem at a root font size of 16 px); the other numbers are
     * those of EventgalleryImageList.js.
     */
    const ROWS_LIST_WIDTH = 986;
    /** The list of a phone the server lays the rows out for as well, and the screen it stands on: 390 px with 16 px beside the list. */
    const ROWS_PHONE_LIST_WIDTH = 358;
    const ROWS_PHONE_SCREEN = 390;
    const ROWS_GAP = 8;
    const ROWS_SAFETY = 0.25;
    const ROWS_NARROW = 50;
    const ROWS_MIN_HEIGHT = 80;
    const ROWS_MIN_IMAGE_WIDTH = 150;

    /**
     * The sizes of an image of the justified rows of the image lists, per image. Up to 64em (a
     * phone, a tablet) a row aims for a share of the width of the list ($narrow, the option
     * "Height of a row on a narrow list"), never more than the option of the height: here that
     * share of the screen and a tenth more, times the proportions of the image.
     * Above 64em the width of rowWidths(): the width the script draws the image in, in a list of
     * 986 px. The script stretches or squeezes every row to the width of the list, by up to a
     * fifth, and the thumbnail sizes are 1.4 to 1.6 apart. The height of a row times the
     * proportions fetched a second file in a stretched row, and a fixed margin on it fetched a
     * file of more than twice the width in a squeezed row. So the file the browser fetches for
     * the first row before any script runs is the one it keeps (EventgalleryImage.js keeps a
     * file which is wide enough). Until the review of #1894 the rows had one estimate for every
     * image, the width of the screen on a phone, and a phone fetched the 1600 px files of the
     * first row and then the files for their drawn width.
     *
     * The first image over several rows ("Height of the first thumbnail") is as high as the rows
     * beside it with their gaps, also on a phone, from the width of the screen on which the script
     * gives it that block (firstImageBlockFrom()); below it the image stands in a row like the
     * others. Without that a tall cover over two rows fetched the file of one row and then the
     * file of its height.
     *
     * @param float $ratio the proportions of the image, width divided by height
     * @param int $rowHeight the height of a row, the option "Height of a thumbnail", in px
     * @param float $width the width of the image from rowWidths()
     * @param int $firstRows the rows the image spans: the option "Height of the first thumbnail"
     *                       for the first image of a list of several, 1 for every other image
     * @param int $narrow the share of the width a row aims for at most, in percent
     * @param float|null $phoneWidth the width of the image from rowWidths() for the list of a phone
     *                               (ROWS_PHONE_LIST_WIDTH): up to 36em the image gets that share
     *                               of the screen. On a phone a row holds one to three images, and
     *                               the script stretches a row of one image by a third and more, so
     *                               the height of a row times the proportions fetched a second file.
     * @return string the sizes attribute, "auto" first
     */
    public static function rows(float $ratio, int $rowHeight, float $width, int $firstRows = 1, int $narrow = self::ROWS_NARROW, ?float $phoneWidth = null): string
    {
        $ratio = $ratio > 0 ? $ratio : 1.5;
        $height = $rowHeight > 0 ? $rowHeight : 250;
        $factor = rtrim(rtrim(number_format($ratio, 4, '.', ''), '0'), '.');
        $row = 'min(' . (int) round($narrow * 1.1) . 'vw, ' . $height . 'px)';
        $sizes = ['auto'];
        if ($phoneWidth !== null && $phoneWidth > 0) {
            $sizes[] = '(max-width: 36em) ' . (ceil($phoneWidth / self::ROWS_PHONE_SCREEN * 1000) / 10) . 'vw';
        }

        $from = $firstRows > 1 ? self::firstImageBlockFrom($ratio, $height, $firstRows, $narrow / 100) : null;
        if ($from === null) {
            $sizes[] = '(max-width: 64em) calc(' . $row . ' * ' . $factor . ')';
        } else {
            if ($from > 0) {
                $sizes[] = '(max-width: ' . ($from - 1) . 'px) calc(' . $row . ' * ' . $factor . ')';
            }
            $sizes[] = '(max-width: 64em) calc((' . $row . ' * ' . $firstRows . ' + ' . (($firstRows - 1) * self::ROWS_GAP) . 'px) * ' . $factor . ')';
        }
        $sizes[] = (int) ceil($width) . 'px';

        return implode(', ', $sizes);
    }

    /**
     * The width of the screen from which the script draws the first image over several rows
     * (firstImageBlock(): the block leaves at least the minimum image width and a gap beside
     * the image), in px, with the row of a phone at the share $narrow of the width up to the
     * height of the option; null when no screen up to 64em draws the block.
     */
    private static function firstImageBlockFrom(float $ratio, int $rowHeight, int $rows, float $narrow): ?int
    {
        $beside = self::ROWS_GAP + self::ROWS_MIN_IMAGE_WIDTH;
        $gaps = ($rows - 1) * self::ROWS_GAP;
        $plateau = $rowHeight / $narrow;

        // the row grows with the screen: width * (1 - narrow * rows * ratio) > beside + ratio * gaps
        $slope = 1 - $narrow * $rows * $ratio;
        if ($slope > 0 && ($beside + $ratio * $gaps) / $slope <= $plateau) {
            return (int) ceil(($beside + $ratio * $gaps) / $slope);
        }

        // the row has the height of the option
        $from = max($plateau, $ratio * ($rows * $rowHeight + $gaps) + $beside);

        return $from <= 1024 ? (int) ceil($from) : null;
    }

    /**
     * The widths the script draws the images of a list of justified rows in, in a list of
     * 986 px: Imagelist.compute() of EventgalleryImageList.js with the rule of a row of
     * EventgalleryRow.js. A change of the rule there is a change here.
     *
     * @param float[] $ratios the proportions of the images in the order of the list (1.5 when
     *                        unknown)
     * @param int $rowHeight the option "Height of a thumbnail" (250 when unknown)
     * @param int $firstRows the option "Height of the first thumbnail": the rows of the first image
     * @param bool $fillLastRow whether the last row fills the width (data-dofilllastrow)
     * @param int $narrow the share of the width a row aims for at most, in percent
     * @param float $listWidth the width of the list: the one of a desktop or ROWS_PHONE_LIST_WIDTH
     * @return float[] one width per image, in the order of the list
     */
    public static function rowWidths(array $ratios, int $rowHeight, int $firstRows = 1, bool $fillLastRow = false, int $narrow = self::ROWS_NARROW, float $listWidth = self::ROWS_LIST_WIDTH): array
    {
        $ratios = array_map(fn ($ratio) => $ratio > 0 ? (float) $ratio : 1.5, array_values($ratios));
        $count = count($ratios);
        $width = $listWidth - self::ROWS_SAFETY;
        $target = min($rowHeight > 0 ? $rowHeight : 250, max(self::ROWS_MIN_HEIGHT, $listWidth * $narrow / 100));
        $widths = [];

        $next = $firstRows > 1 && $count > 1 ? self::firstImageBlock($ratios, $widths, $width, $target, $firstRows, $fillLastRow) : 0;
        while ($next < $count) {
            $end = self::fillRow($ratios, $next, $width, $target, true);
            $keep = $end >= $count && !$fillLastRow && self::fitsAtItsHeight($ratios, $next, $end, $target, $width);
            self::place($ratios, $next, $end, $keep ? $target : self::justifiedHeight($ratios, $next, $end, $width), $widths);
            $next = $end;
        }
        ksort($widths);

        return $widths;
    }

    /**
     * The first image over several rows and the rows beside it (firstImageBlock() of the
     * script): the rows beside it are justified to the width it leaves, and its height is the
     * sum of their heights and gaps.
     *
     * @return int how many images the block took, 0 when the first image stands in its row
     */
    private static function firstImageBlock(array $ratios, array &$widths, float $width, float $target, int $rows, bool $fillLastRow): int
    {
        $gap = self::ROWS_GAP;
        $count = count($ratios);
        $first = $ratios[0];
        $aimedHeight = $rows * $target + ($rows - 1) * $gap;
        if ($first * $aimedHeight + $gap + self::ROWS_MIN_IMAGE_WIDTH >= $width) {
            return 0;
        }

        $sideWidth = $width - $gap - $first * $aimedHeight;
        $sideRows = [];
        $next = 1;
        while ($next < $count && count($sideRows) < $rows) {
            $end = self::fillRow($ratios, $next, $sideWidth, $target, false);
            $sideRows[] = [$next, $end];
            $next = $end;
        }
        $last = count($sideRows) - 1;

        $solve = function (bool $keepLast) use ($ratios, $sideRows, $last, $target, $gap, $width, $first): array {
            $a = 0;
            $c = (count($sideRows) - 1) * $gap;
            foreach ($sideRows as $index => [$start, $end]) {
                if ($keepLast && $index === $last) {
                    $c += $target;
                } else {
                    $sum = self::ratioSum($ratios, $start, $end);
                    $a += 1 / $sum;
                    $c -= ($end - $start - 1) * $gap / $sum;
                }
            }
            $height = ($a * ($width - $gap) + $c) / (1 + $a * $first);

            return [$height, $width - $gap - $first * $height];
        };
        $keepLast = $next >= $count && !$fillLastRow;
        [$height, $side] = $solve($keepLast);
        if ($keepLast && !self::fitsAtItsHeight($ratios, $sideRows[$last][0], $sideRows[$last][1], $target, $side)) {
            $keepLast = false;
            [$height, $side] = $solve(false);
        }
        if (!($height > 0) || $side < self::ROWS_MIN_IMAGE_WIDTH || $height > $aimedHeight * 2 || $height < $aimedHeight / 2) {
            return 0;
        }

        $widths[0] = $first * $height;
        foreach ($sideRows as $index => [$start, $end]) {
            $rowHeight = $keepLast && $index === $last ? $target : self::justifiedHeight($ratios, $start, $end, $side);
            self::place($ratios, $start, $end, $rowHeight, $widths);
        }

        return $next;
    }

    /**
     * One row of the script (Row.add()): images at the height it aims for until the next one
     * does not fit; one which makes the row less than a fifth too wide still goes in, and a
     * lone image takes the next one when that brings the row closer to its height.
     *
     * @return int the position after the last image of the row
     */
    private static function fillRow(array $ratios, int $start, float $maxWidth, float $maxHeight, bool $joinsLoneImage): int
    {
        $used = 0;
        $next = $start;
        while ($next < count($ratios)) {
            $images = $next - $start;
            $imageWidth = $ratios[$next] * $maxHeight;
            $taken = $used + $images * self::ROWS_GAP;
            $fits = $images === 0 || $taken + $imageWidth <= $maxWidth
                || abs($maxWidth - $taken - $imageWidth) / $maxWidth < 0.2;
            if (!$fits && $joinsLoneImage && $images === 1) {
                $off = fn ($height) => max($height, $maxHeight) / min($height, $maxHeight);
                $fits = $off(($maxWidth - self::ROWS_GAP) / ($ratios[$start] + $ratios[$next]))
                    < $off(self::justifiedHeight($ratios, $start, $next, $maxWidth));
            }
            if (!$fits) {
                break;
            }
            $used += $imageWidth;
            $next++;
        }

        return $next;
    }

    private static function ratioSum(array $ratios, int $start, int $end): float
    {
        return array_sum(array_slice($ratios, $start, $end - $start));
    }

    /** the height at which the images of a row fill a width exactly */
    private static function justifiedHeight(array $ratios, int $start, int $end, float $width): float
    {
        return ($width - ($end - $start - 1) * self::ROWS_GAP) / self::ratioSum($ratios, $start, $end);
    }

    /** whether the images of a row fit into a width at the height the row aims for */
    private static function fitsAtItsHeight(array $ratios, int $start, int $end, float $target, float $width): bool
    {
        return self::ratioSum($ratios, $start, $end) * $target + ($end - $start - 1) * self::ROWS_GAP <= $width;
    }

    private static function place(array $ratios, int $start, int $end, float $height, array &$widths): void
    {
        for ($index = $start; $index < $end; $index++) {
            $widths[$index] = $ratios[$index] * $height;
        }
    }

    /**
     * The options of the thumbnail at a position of a list.
     *
     * @param int $index the position of the image in the list, counted from 0
     * @param int $first the position of the first image of the list in its event, counted
     *                   from 0 (the limitstart of the paging)
     * @param int $count the number of images of the event (0 when unknown: the image is then
     *                   named after its event when it has no words)
     * @param int $eager how many images of the list load eagerly (EAGER; 0 for a module,
     *                   which may stand far down the page)
     * @param array $options what the layout adds: sizes, or box and crop, class, loading
     * @return array the options of File::getThumbnailTag()
     */
    public static function of(int $index, int $first, int $count, int $eager, array $options = []): array
    {
        return array_merge(self::loading($index, $eager) + [
            'position' => $first + $index + 1,
            'count' => $count > 0 ? $count : null,
        ], $options);
    }

    /**
     * @param int $index the position in the list, counted from 0
     * @param int $eager how many images of the list load eagerly
     * @return array the loading, and the high fetch priority of the first image of a list
     *               which loads eagerly
     */
    private static function loading(int $index, int $eager): array
    {
        return ['loading' => $index < $eager ? 'eager' : 'lazy'] + ($index === 0 && $eager > 0 ? ['priority' => true] : []);
    }

    /**
     * The options of the cover of an event or a category at a position of a list: the sizes
     * of the layout and the loading, no position - a cover stands for its event, not for a
     * place in it, so a cover without words is named after the event.
     *
     * @param int $index the position of the cover in the list, counted from 0
     * @param int $eager how many covers of the list load eagerly
     * @param array $options what the layout adds: the sizes
     * @return array the options of File::getThumbnailTag()
     */
    public static function cover(int $index, int $eager, array $options = []): array
    {
        return array_merge(self::loading($index, $eager), $options);
    }
}
