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
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventListData;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeSet;

defined('ABSPATH') || exit;

/**
 * What the screens of the images hand their templates on every platform (concepts/image-screens.md,
 * "Who prepares what"): the header card of the image list, the row of one image for the answer of
 * the inline editor, the hints of the image form and of the inline editor, and the rules of the
 * date taken. The views of Joomla and the screens of the WordPress plugin ask this class; what is
 * the platform's - its forms, its user state - stays with them.
 */
final class FileScreenData
{
    /** The width of the main image in the header card: shown 120 px wide, twice for sharp screens. */
    public const SUMMARY_IMAGE_WIDTH = 240;

    /**
     * The fields of the form which change a state of the image, as Publish and the flag actions of
     * the image list do: disabled and not stored for a user without core.edit.state.
     */
    public const STATE_FIELDS = ['published', 'ismainimage', 'ismainimageonly'];

    /**
     * The header card: the event (its main image, title, folder and source), its images, their
     * order and the format set - all of them for the whole event, whatever the search and the
     * filters of the list.
     *
     * @param bool $canEdit the images of the event can be changed here (not Flickr)
     * @param array{attribute: string, direction: string} $order the order of the event (FileListData::folderOrder())
     */
    public static function summary(Folder $folder, bool $canEdit, array $order): array
    {
        $translator = Container::translator();
        $listData = new FileListData(Container::get(DatabaseInterface::class));

        $image = null;
        foreach ($folder->getFiles(0, 1, 1) as $file) {
            /** @var File $file */
            $image = $file->getThumbUrl(self::SUMMARY_IMAGE_WIDTH);
        }

        $set = $folder->getImageTypeSet();
        $sourceKey = EventListData::sourceKey($folder->getFolderType()->getId());
        $sortable = $folder->isSortable() && $canEdit;
        // a source which brings its order along (Flickr): its "ordering" is the order of the album
        $orderKey = (!$sortable && $order['attribute'] === 'ordering')
            ? 'COM_EVENTGALLERY_FILES_ORDER_SOURCE'
            : FileListData::orderKey($order['attribute'], $order['direction']);

        return [
            'id' => (int)$folder->getId(),
            'name' => EventListData::title($folder, (string)$folder->getFolderName()),
            'folder' => (string)$folder->getFolderName(),
            'source' => $translator->t($sourceKey ?? 'COM_EVENTGALLERY_EVENTS_SOURCE_UNKNOWN'),
            'sourceId' => (int)$folder->getFolderType()->getId(),
            'image' => $image,
            'counts' => $listData->summary((string)$folder->getFolderName()),
            'hitsCount' => (bool)$folder->supportsFileHitCount(),
            'order' => $order,
            'orderKey' => $orderKey,
            'shuffled' => $folder->doShuffleImages() || Main::getInstance()->getEventsList()->doShuffleImages(),
            'sortable' => $sortable,
            'formatSet' => $set instanceof ImageTypeSet ? ['id' => (int)$set->getId(), 'name' => (string)$set->getName()] : null,
            'upload' => (bool)$folder->supportsFileUpload(),
        ];
    }

    /**
     * What the row of the image list shows for one image (FileListData::row()), with the name and
     * the state of its own format set as the list reads them: the answer of the inline editor.
     *
     * @param object|null $fallback the row when the image is not found, e.g. the item of a form
     */
    public static function row(int $id, ?File $file, ?object $fallback = null): array
    {
        $db = Container::get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('file.*')
            ->select([$db->quoteName('ts.name', 'imagetypeset_name'), $db->quoteName('ts.published', 'imagetypeset_published')])
            ->from($db->quoteName('#__eventgallery_file', 'file'))
            ->join('LEFT', $db->quoteName('#__eventgallery_imagetypeset', 'ts'),
                $db->quoteName('ts.id') . ' = ' . $db->quoteName('file.imagetypesetid') . ' AND ' . $db->quoteName('file.imagetypesetid') . ' > 0')
            ->where($db->quoteName('file.id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $item = $db->setQuery($query)->loadObject();

        return FileListData::row($item ?: ($fallback ?? (object)['id' => $id, 'file' => '']), $file);
    }

    /**
     * The hints of the image form and of the inline editor which depend on the event: the set the
     * image sells without a set of its own (`parentset`), and the Position of the inline editor -
     * only for a list which may be reordered ($reorder) and an event in manual order - with the
     * number of images as its maximum and in its hint.
     *
     * @param object      $form   a form of the platform with the fields of forms/file.xml
     * @param Folder|null $folder the event of the image
     * @param int         $id     the image
     * @return array{show: bool, value: int, total: int} the Position
     */
    public static function prepareForm(object $form, ?Folder $folder, int $id, bool $reorder): array
    {
        $position = ['show' => false, 'value' => 0, 'total' => 0];

        $set = $folder !== null ? $folder->getImageTypeSet() : null;
        if ($set instanceof ImageTypeSet) {
            $form->setFieldAttribute('imagetypesetid', 'parentset', (string)$set->getName());
        }

        if ($folder === null || !$reorder || !FileOrdering::isManual($folder)) {
            return $position;
        }

        $ordering = FileOrdering::of(Container::get(DatabaseInterface::class), $folder);
        $total = count($ordering->sequence());
        $value = (int)$ordering->positionOf($id);
        $form->setFieldAttribute('position', 'max', (string)$total);
        $form->setFieldAttribute('position', 'description', Container::translator()->t('COM_EVENTGALLERY_FILE_POSITION_DESCRIPTION', $total));
        $form->setValue('position', null, $value);

        return ['show' => true, 'value' => $value, 'total' => $total];
    }

    /**
     * The inline editor shows the title on one line; the caption stays a text area.
     *
     * @param object $form a form of the platform with the fields of forms/file.xml
     */
    public static function forTheInlineEditor(object $form): void
    {
        $form->setFieldAttribute('title', 'inputtype', 'text');
    }

    /**
     * "Date taken" is stored as digits, YYYYmmddHHiiss. The form shows it with the calendar of the
     * platform when it can be converted without loss: empty, or fourteen digits of a real date. Some
     * sources store more (an offset after the time, "20221017125207+0100", or a year before 0);
     * those images keep the text field with the hint of the format, and a save stores what it holds.
     *
     * @param object $form a form of the platform with the fields of forms/file.xml, bound
     * @return bool whether the field is the calendar now
     */
    public static function useCalendarForCreationDate(object $form): bool
    {
        $value = self::creationDateForForm((string)$form->getValue('creation_date'));
        if ($value === null) {
            return false;
        }

        $form->setFieldAttribute('creation_date', 'type', 'calendar');
        $form->setFieldAttribute('creation_date', 'showtime', 'true');
        $form->setFieldAttribute('creation_date', 'format', '%Y-%m-%d %H:%M:%S');
        $form->setFieldAttribute('creation_date', 'translateformat', 'false');
        $form->setFieldAttribute('creation_date', 'description', 'COM_EVENTGALLERY_FILE_CREATION_DATE_CALENDAR_DESCRIPTION');
        $form->setValue('creation_date', null, $value);

        return true;
    }

    /**
     * The date taken as the calendar shows it (Y-m-d H:i:s), '' for none, null when the stored value
     * is not fourteen digits of a real date - the calendar would lose it. A value of the calendar
     * (the input of a failed save) is taken as it is.
     */
    public static function creationDateForForm(string $stored): ?string
    {
        $stored = trim($stored);
        if ($stored === '') {
            return '';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}(:\d{2})?)?$/', $stored)) {
            return $stored;
        }

        // only the fourteen digits: the calendar would drop an offset after them
        $date = preg_match('/^\d{14}$/', $stored) ? FileListData::takenDate($stored) : null;

        return $date !== null ? $date->format('Y-m-d H:i:s') : null;
    }

    /**
     * The date taken as it is stored: a value of a calendar - Joomla's (Y-m-d H:i:s, Y-m-d H:i or
     * Y-m-d) or the input of a browser (Y-m-dTH:i:s, Y-m-dTH:i) - becomes YYYYmmddHHiiss, anything
     * else - the digits of the text field - stays as it was typed.
     */
    public static function creationDateForStorage(?string $value): string
    {
        $value = trim((string)$value);

        foreach (['!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d', '!Y-m-d\TH:i:s', '!Y-m-d\TH:i'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $value);
            if ($date !== false && $date->format(substr($format, 1)) === $value) {
                return $date->format('YmdHis');
            }
        }

        return $value;
    }
}
