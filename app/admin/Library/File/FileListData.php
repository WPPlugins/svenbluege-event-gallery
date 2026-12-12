<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Administrator\Library\File;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;

defined('ABSPATH') || exit;

/**
 * What the image list of an event shows besides the columns of its rows: the numbers of the header
 * card (one query for the whole event), the order the site shows the images in and its words, and
 * what one row shows - the same for the list and for the answer of the inline editor, which puts
 * the texts cell of a row back into the page. See documentation_internal/concepts/image-screens.md.
 */
class FileListData
{
    /** The columns an event may sort its images by; anything else falls back to the ordering. */
    public const SORT_ATTRIBUTES = ['ordering', 'file', 'creation_date'];

    /** The width the list asks for; the cell shows the thumbnail at 96 x 72 (64 x 48 on a phone). */
    public const THUMB_WIDTH = 104;

    /**
     * @var DatabaseInterface
     */
    private $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    /**
     * The numbers of the header card, for all images of the event whatever the search and the
     * filters of the list: the images, the published ones, their hits, the main images, the images
     * which are left out of the image list, and the images with a format set of their own (a set
     * which still exists).
     *
     * @return array{total: int, published: int, hits: int, main: int, hidden: int, ownSet: int}
     */
    public function summary(string $folder): array
    {
        $db = $this->db;
        $sum = static function (string $condition) use ($db): string {
            return 'COALESCE(SUM(CASE WHEN ' . $condition . ' THEN 1 ELSE 0 END), 0)';
        };

        $query = $db->getQuery(true)
            ->select([
                'COUNT(1) AS ' . $db->quoteName('total'),
                $sum($db->quoteName('file.published') . ' = 1') . ' AS ' . $db->quoteName('published'),
                'COALESCE(SUM(' . $db->quoteName('file.hits') . '), 0) AS ' . $db->quoteName('hits'),
                $sum($db->quoteName('file.ismainimage') . ' = 1') . ' AS ' . $db->quoteName('main'),
                $sum($db->quoteName('file.ismainimageonly') . ' = 1') . ' AS ' . $db->quoteName('hidden'),
                $sum($db->quoteName('ts.id') . ' IS NOT NULL') . ' AS ' . $db->quoteName('ownSet'),
            ])
            ->from($db->quoteName('#__eventgallery_file', 'file'))
            ->join('LEFT', $db->quoteName('#__eventgallery_imagetypeset', 'ts'),
                $db->quoteName('ts.id') . ' = ' . $db->quoteName('file.imagetypesetid') . ' AND ' . $db->quoteName('file.imagetypesetid') . ' > 0')
            ->where($db->quoteName('file.folder') . ' = :folder')
            ->bind(':folder', $folder, ParameterType::STRING);

        $row = $db->setQuery($query)->loadObject();

        return [
            'total' => (int)($row->total ?? 0),
            'published' => (int)($row->published ?? 0),
            'hits' => (int)($row->hits ?? 0),
            'main' => (int)($row->main ?? 0),
            'hidden' => (int)($row->hidden ?? 0),
            'ownSet' => (int)($row->ownSet ?? 0),
        ];
    }

    /**
     * The order the site shows the images of an event in: the column and the direction of the
     * event, each of them falling back to the options of the component when the event leaves it
     * empty ("Use Global"), as Folder::getFiles() does. An unknown column is the ordering.
     *
     * @return array{attribute: string, direction: string} direction is ASC or DESC
     */
    public static function eventOrder(?string $attribute, ?string $direction, ?Main $config = null): array
    {
        $attribute = trim((string)$attribute);
        $direction = trim((string)$direction);

        if ($attribute === '' || $direction === '') {
            $config = $config ?? Main::getInstance();
            if ($attribute === '') {
                $attribute = (string)$config->getEventsList()->getSortFilesByColumn();
            }
            if ($direction === '') {
                $direction = (string)$config->getEventsList()->getSortFilesByDirection();
            }
        }

        if (!in_array($attribute, self::SORT_ATTRIBUTES, true)) {
            $attribute = 'ordering';
        }

        return [
            'attribute' => $attribute,
            'direction' => strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC',
        ];
    }

    /**
     * The order of a folder, see eventOrder(); without a folder the order of the options.
     *
     * @return array{attribute: string, direction: string}
     */
    public static function folderOrder(?Folder $folder): array
    {
        return $folder !== null
            ? self::eventOrder($folder->getSortAttribute(), $folder->getSortDirection())
            : self::eventOrder('', '');
    }

    /**
     * The words of an order: "Manual order, ascending", "File name, A–Z", "Date taken, newest first".
     */
    public static function orderKey(string $attribute, string $direction): string
    {
        $descending = strtoupper($direction) === 'DESC';

        switch ($attribute) {
            case 'file':
                return $descending ? 'COM_EVENTGALLERY_FILES_ORDER_FILE_DESC' : 'COM_EVENTGALLERY_FILES_ORDER_FILE_ASC';
            case 'creation_date':
                return $descending ? 'COM_EVENTGALLERY_FILES_ORDER_DATE_DESC' : 'COM_EVENTGALLERY_FILES_ORDER_DATE_ASC';
            default:
                return $descending ? 'COM_EVENTGALLERY_FILES_ORDER_MANUAL_DESC' : 'COM_EVENTGALLERY_FILES_ORDER_MANUAL_ASC';
        }
    }

    /**
     * The date an image was taken, from the column creation_date: YYYYmmddHHiiss, which the IPTC
     * data of a camera may follow with the offset of its time zone (20251003155512+0100). The
     * date is the time of the camera, the offset is left aside. Null when the column holds
     * anything else.
     */
    public static function takenDate(?string $stored): ?\DateTimeImmutable
    {
        if (!preg_match('/^(\d{14})([+-]\d{4})?$/', trim((string)$stored), $parts)) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!YmdHis', $parts[1]);

        return ($date !== false && $date->format('YmdHis') === $parts[1]) ? $date : null;
    }

    /**
     * What one row of the list shows. $item is a row of FilesModel::getListQuery() (the columns of
     * #__eventgallery_file and the name and state of its own format set), $file the file object,
     * which knows the thumbnail and the texts in the language of the page.
     *
     * @return array<string, mixed>
     */
    public static function row(object $item, ?File $file): array
    {
        $fileName = (string)$item->file;
        $title = $file !== null ? trim(Container::textFilter()->withoutTags((string)$file->getFileTitle())) : '';
        $caption = $file !== null ? trim(Container::textFilter()->withoutTags((string)$file->getFileCaption())) : '';

        $ownSet = null;
        if ((int)($item->imagetypesetid ?? 0) > 0 && isset($item->imagetypeset_name) && $item->imagetypeset_name !== null) {
            $ownSet = [
                'id' => (int)$item->imagetypesetid,
                'name' => (string)$item->imagetypeset_name,
                'published' => (int)($item->imagetypeset_published ?? 0) === 1,
            ];
        }

        // the size of the stored image; a record without it (an older one, some sources) has none
        $width = (int)($item->width ?? 0);
        $height = (int)($item->height ?? 0);

        return [
            'id' => (int)$item->id,
            'file' => $fileName,
            'title' => $title,
            'name' => $title !== '' ? $title : $fileName,
            'caption' => $caption,
            'taken' => self::takenDate($item->creation_date ?? null),
            'hits' => (int)($item->hits ?? 0),
            'published' => (int)($item->published ?? 0) === 1,
            'main' => (int)($item->ismainimage ?? 0) === 1,
            // stored inverted: ismainimageonly = 1 leaves the image out of the image list
            'inList' => (int)($item->ismainimageonly ?? 0) !== 1,
            'ownSet' => $ownSet,
            'video' => $file !== null && $file->isVideo(),
            'thumb' => $file !== null ? (string)$file->getThumbUrl(self::THUMB_WIDTH) : '',
            'large' => $file !== null ? (string)($file->isVideo() ? $file->getVideoUrl() : $file->getImageUrl(null, null, true)) : '',
            'width' => $file !== null ? (int)$file->getLightboxImageWidth() : 0,
            'height' => $file !== null ? (int)$file->getLightboxImageHeight() : 0,
            // the size of the stored image, apart from the lightbox size above: null without a size
            'size' => ($width > 0 && $height > 0) ? ['width' => $width, 'height' => $height] : null,
            // language key => value, only what the image has: the same items the lightbox of the site prints
            'exif' => $file !== null ? $file->getExifItems() : [],
        ];
    }

    /**
     * The thumbnail of an image of a folder, or an empty string while the image does not exist -
     * the download log, Image Reports and the sales statistics show images which may be gone.
     */
    public static function thumbnail(string $folder, string $file, int $width): string
    {
        try {
            $image = FileFactory::getInstance()->getFile($folder, $file);
        } catch (\Throwable $e) {
            return '';
        }

        return $image !== null ? (string)$image->getThumbUrl($width) : '';
    }
}
