<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Event;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Common\NameRefusal;
use Svenbluege\Component\Eventgallery\Site\Library\Common\SafeName;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;
use Svenbluege\Component\Eventgallery\Site\Library\File\FileRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderName;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderRecord;
use Svenbluege\Component\Eventgallery\Site\Library\FolderType;
use Svenbluege\Component\Eventgallery\Site\Library\Form\FoldertypeField;

defined('ABSPATH') || exit;

/**
 * The folder name of the event form and the rename of a folder after a save, on every platform:
 * the form of the Joomla backend (Model\EventModel, Controller\EventController, shells over this
 * class) and the event screen of the WordPress plugin ask the same rules. See
 * documentation_internal/concepts/event-form.md, "The folder name".
 *
 * A **new** name - a new event, a changed folder name - is cleaned (clean()) and then asked
 * refusal(); the **stored** name of a saved event is neither: the sync takes names from the
 * server and the bucket which the clean would change. "Stored" is the name in the database for
 * the event of the id the save writes, read before the save (storedFolder()); a posted id plays no
 * part.
 *
 * The sentences are the ones the Joomla form always said, in the same order. Where a sentence
 * names a value, the value is escaped for HTML when the caller shows the sentence as HTML (the
 * messages of Joomla), and left as it is when the caller escapes the whole sentence (WordPress).
 */
final class EventFolderRules
{
    /** The table of the line items, whose rows name the folder of their image. */
    private const LINE_ITEMS = '#__eventgallery_imagelineitem';

    /**
     * The folder name as the save takes it: for every source but Flickr, whose folder name is the
     * album ID, a separator, `&` and `?` become `_`, then the rule of Joomla's Folder::makeSafe()
     * (Common\SafeName::folder()). The stored name of the saved event is not cleaned.
     *
     * @param array<string, mixed> $data the fields of the form; foldertypeid and folder are read
     * @param int                  $id   the event the save writes; 0 for a new one
     *
     * @return array<string, mixed> the fields with the folder as the save takes it
     */
    public static function clean(array $data, int $id): array
    {
        // a loose comparison, as the form always made it: "2" is the source Flickr
        if (\in_array($data['foldertypeid'] ?? null, [FolderType::FLICKR]) || self::isStored($id, (string) ($data['folder'] ?? ''))) {
            return $data;
        }

        $folder = (string) ($data['folder'] ?? '');
        $folder = str_replace(DIRECTORY_SEPARATOR, '_', $folder);
        $folder = str_replace('&', '_', $folder);
        $folder = str_replace('?', '_', $folder);
        $data['folder'] = SafeName::folder($folder);

        return $data;
    }

    /**
     * The sentence for an empty folder (also one of blanks) in the words of the input of the chosen
     * source ("Enter a folder name.", "Enter the album ID, or choose the album."), as the browser
     * says it; null when the folder is not empty.
     *
     * @param array<string, mixed> $data the fields of the form
     */
    public static function emptyFolder(array $data): ?string
    {
        if (trim((string) ($data['folder'] ?? '')) !== '') {
            return null;
        }

        return Container::translator()->t(FoldertypeField::requiredMessageKey($data['foldertypeid'] ?? null));
    }

    /**
     * Why the save refuses the folder name, in the order of the checks; null when it is taken:
     *
     * 1. an empty folder (emptyFolder());
     * 2. a name which is not plain (FolderName::isPlain()) - for every source;
     * 3. a new name which the sync would refuse for a new folder (FolderName::refusal());
     * 4. a changed name of a saved S3 event: its images are stored under the old one;
     * 5. a name another event holds - the database compares, so its collation decides.
     *
     * @param array<string, mixed> $data   the fields of the form, the folder as clean() left it
     * @param int                  $id     the event the save writes; 0 for a new one
     * @param bool                 $asHtml the caller shows the sentence as HTML: the values in it
     *                                     are escaped
     */
    public static function refusal(array $data, int $id, bool $asHtml): ?string
    {
        return self::emptyFolder($data) ?? self::nameRefusal((string) ($data['folder'] ?? ''), $id, $asHtml);
    }

    /**
     * The checks 2 to 5 of refusal(), for a folder name which is not empty: what the Joomla form
     * asks after the rules of its fields.
     */
    public static function nameRefusal(string $folder, int $id, bool $asHtml): ?string
    {
        $translator = Container::translator();
        $value = static fn (string $text): string => $asHtml ? htmlspecialchars($text, ENT_QUOTES, 'UTF-8') : $text;

        if (!FolderName::isPlain($folder)) {
            return $translator->t('COM_EVENTGALLERY_EVENT_FOLDER_INVALID');
        }

        // the rule of the sync for a new folder; the stored name stays what it is
        if (!self::isStored($id, $folder)) {
            $why = FolderName::refusal($folder);
            if ($why !== null) {
                return $translator->t('COM_EVENTGALLERY_NAME_FOLDER_OF_THE_FORM', $value(NameRefusal::sentence($why, $folder, true)));
            }
        }

        $stored = self::storedFolder($id);
        if ($stored !== null && (int) $stored->foldertypeid === FolderType::S3 && (string) $stored->folder !== $folder) {
            return $translator->t('COM_EVENTGALLERY_EVENT_S3_FOLDER_LOCKED');
        }

        $other = self::otherEventOfFolder($folder, $id);
        if ($other !== null) {
            return $translator->t(
                'COM_EVENTGALLERY_EVENT_FOLDER_EXISTS',
                $value((string) $other->folder),
                $value((string) (new Localizablestring((string) $other->description))->get()),
                (int) $other->id
            );
        }

        return null;
    }

    /**
     * Whether the folder name of a copy is free: no event holds it. A copy needs a folder of its
     * own, and the save of a copy is refused with this sentence before anything else.
     *
     * @return string|null the sentence of the refusal; null when the name is free
     */
    public static function copyRefusal(string $folder): ?string
    {
        return self::otherEventOfFolder($folder, 0) !== null ? Container::translator()->t('COM_EVENTGALLERY_EVENT_COPY_ERROR') : null;
    }

    /**
     * The user groups of the form (`usergroups`, a list) as the column of the table holds them:
     * the keys separated by a comma, '' for none.
     *
     * @param array<string, mixed> $data the fields of the form
     */
    public static function groupsColumn(array $data): string
    {
        if (!isset($data['usergroups']) || \count((array) $data['usergroups']) == 0) {
            return '';
        }

        return implode(',', (array) $data['usergroups']);
    }

    /**
     * The folder name and the source of a saved event as they are in the database, null for a new
     * or unknown one: what a save may change them from. Read before the save, for the event the
     * save writes.
     *
     * @return object|null with id, folder and foldertypeid
     */
    public static function storedFolder(int $id): ?object
    {
        if ($id <= 0) {
            return null;
        }
        $db = Container::get(DatabaseInterface::class);

        return $db->setQuery(
            $db->getQuery(true)
                ->select([$db->quoteName('id'), $db->quoteName('folder'), $db->quoteName('foldertypeid')])
                ->from($db->quoteName(FolderRecord::TABLE))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject() ?: null;
    }

    /**
     * The event other than $exceptId which holds the folder name $folder, null when there is none.
     * A folder name belongs to one event: the column has a unique key, and the images, the line
     * items and the bucket know an event by it.
     *
     * @return object|null with id, folder and description (the title, as stored)
     */
    public static function otherEventOfFolder(string $folder, int $exceptId): ?object
    {
        $db = Container::get(DatabaseInterface::class);

        return $db->setQuery(
            $db->getQuery(true)
                ->select([$db->quoteName('id'), $db->quoteName('folder'), $db->quoteName('description')])
                ->from($db->quoteName(FolderRecord::TABLE))
                ->where($db->quoteName('folder') . ' = :folder')
                ->where($db->quoteName('id') . ' != :id')
                ->bind(':folder', $folder)
                ->bind(':id', $exceptId, ParameterType::INTEGER),
            0,
            1
        )->loadObject() ?: null;
    }

    /**
     * After the save of a saved event whose folder name changed: the folder of a local event is
     * moved (renameLocalFolder()) - only a local event has a folder on this server -, and the rows
     * of the images and of the line items get the new name, for every source and also when the
     * folder could not be moved. Nothing for a name which did not change or is empty.
     *
     * @param object $stored    the event as storedFolder() read it before the save
     * @param string $newFolder the folder name the save stored
     */
    public static function rename(object $stored, string $newFolder): void
    {
        $oldFolder = (string) ($stored->folder ?? '');
        if ($oldFolder === '' || $newFolder === '' || $oldFolder === $newFolder) {
            return;
        }

        if ((int) ($stored->foldertypeid ?? -1) === FolderType::LOCAL) {
            self::renameLocalFolder($oldFolder, $newFolder);
        }
        self::renameRows($oldFolder, $newFolder);
    }

    /**
     * Moves the folder of a local event below the image folder to a new name there. The old
     * folder has to be directly below the image folder and no link (FolderName::directlyBelow()),
     * the new name has to be plain, and nothing may be at the new path - a folder, a file or a
     * link. Anything else moves nothing. The move is the disk port's.
     *
     * @param string|null $baseDir the image folder; the one of the paths port when left out
     *
     * @return bool whether the folder was moved
     */
    public static function renameLocalFolder(string $oldFolder, string $newFolder, ?string $baseDir = null): bool
    {
        $from = FolderName::directlyBelow($baseDir ?? Container::paths()->images(), $oldFolder);
        if ($from === null || !FolderName::isPlain($newFolder)) {
            return false;
        }
        $to = \dirname($from) . DIRECTORY_SEPARATOR . $newFolder;
        if (file_exists($to) || is_link($to)) {
            return false;
        }

        return Container::disk()->move($from, $to);
    }

    /**
     * The rows of the images and of the line items of the old folder name get the new one.
     */
    public static function renameRows(string $oldFolder, string $newFolder): void
    {
        $db = Container::get(DatabaseInterface::class);
        foreach ([FileRecord::TABLE, self::LINE_ITEMS] as $table) {
            $db->setQuery(
                $db->getQuery(true)
                    ->update($db->quoteName($table))
                    ->set($db->quoteName('folder') . ' = :newFolder')
                    ->where($db->quoteName('folder') . ' = :oldFolder')
                    ->bind(':newFolder', $newFolder)
                    ->bind(':oldFolder', $oldFolder)
            )->execute();
        }
    }

    /** Whether $folder is the stored folder name of the saved event $id: a name nobody cleans or asks again. */
    private static function isStored(int $id, string $folder): bool
    {
        $stored = self::storedFolder($id);

        return $stored !== null && (string) $stored->folder === $folder;
    }
}
