<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Sync;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\SyncApi;
use Svenbluege\Component\Eventgallery\Site\Library\Common\MediaHelper;
use Svenbluege\Component\Eventgallery\Site\Library\Common\NameRefusal;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Security;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\File\FileName;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderName;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\LocalFolder;
use Svenbluege\Component\Eventgallery\Site\Library\FolderType;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Eventgallery\WordPress\Plugin;
use Svenbluege\Eventgallery\WordPress\Sitemap\Sitemaps;
use Svenbluege\Eventgallery\WordPress\Thumbnails\ThumbnailGenerator;

defined('ABSPATH') || exit;

/**
 * Makes events of the folders of images below the upload folder, and keeps them in step with
 * their folders.
 *
 * A site owner puts a folder per event into `<uploads>/eventgallery/` - by SFTP, by a file
 * manager -, and this class does what Sync Database does on Joomla, with the classes which do
 * it there: a folder which is no event yet becomes one (Folder\LocalFolder::addNewFolder(),
 * stored through the records port by the rules of the record, Folder\FolderRecord), an image
 * which has no row gets one and a row whose file is gone is removed
 * (LocalFolder::syncDirectory()), every image gets its size and what its camera and its editor
 * wrote into it (File\LocalFile::syncFile()) - both by the steps of Sync Database, the action
 * class of the backend (Administrator\Library\Backend\SyncApi::syncRows(), syncFile()), so the
 * screen and WP-CLI go one way -, and then the thumbnails are made, without which
 * a page shows nothing (Thumbnails\ThumbnailGenerator). `wp eventgallery sync` runs it
 * (Cli\Command); it knows nothing of WP-CLI, so a screen can run it as well, and it says what
 * it says through the translator, with the language keys of the backend of the component: a
 * refused name with the sentence the sync of Joomla says (Common\NameRefusal).
 *
 * What is its own is what it takes. A name comes from who put the folder there, and ends in
 * a row, an address, a shortcode and a terminal. A new folder becomes an event under the name
 * it has, as on Joomla - with a blank inside, a round bracket, `+`, `&`, `#`, an umlaut and every
 * other character -, unless the name is no folder name an event can have and a page can show
 * (Folder\FolderName: what is no name of a file, and a dot or a blank at its start or its
 * end), and unless an event has it in another spelling. A new file gets its row under
 * the name it has, as on Joomla - with its blanks, commas, brackets, umlauts and every other
 * character -, unless the name is no name of one file in one folder (File\FileName: a
 * backslash, two dots in a row, a control character, `<` or `>`, a character reference like
 * `&amp;`, bytes which are no text, more than 125 characters), and unless another row has it in another spelling. Who writes a
 * name into an address, an attribute or the name of a thumbnail encodes it for that place. A
 * file is taken by what it is, not by what it is called: an image by its content, of a kind
 * the application shows. Everything else stays where it is, gets no row, and is said by name
 * with the reason - to who runs the sync, and in the log of Event Gallery. Nothing here
 * deletes or changes a file of a folder of images; what it writes there is the empty page
 * which keeps a web server from listing the folder.
 *
 * A run can be repeated and interrupted: a row is written by one statement, the metadata and
 * the thumbnails of an image are made again where they are missing, and a thumbnail is moved
 * into place when it is whole.
 *
 * An event on S3 is synced with its folder in the bucket of its account, as Sync Database does
 * it (bucket()): the folders of the buckets which are no event yet become events, and an event
 * whose folder in the bucket is empty is unpublished, as on Joomla - --prune removes no event on
 * S3. An object is taken by its name, as there is no file here to read (refusedRemoteFile()).
 * Where the plugin lacks the class of the folders on S3 - the free zip leaves S3 out - an event
 * on S3 is not local, as one on Flickr, and no bucket is read.
 */
final class FolderSync
{
    /** A folder became an event in this run. */
    public const ADDED = 'added';

    /** An event which was there, in step with its folder now. */
    public const SYNCED = 'synced';

    /** An event whose folder is gone, left as it is. */
    public const MISSING = 'missing';

    /** An event whose folder is gone, removed because the run was asked to. */
    public const REMOVED = 'removed';

    /** A folder which is no event and was not made one. */
    public const SKIPPED = 'skipped';

    /** An event whose images lie elsewhere: Flickr, a shared page. */
    public const NOT_LOCAL = 'left alone';

    /** The folder or the event could not be worked on. */
    public const FAILED = 'failed';

    /** How long the name of an event and of an image may be, in characters: the columns `folder` and `file`. */
    public const LONGEST_NAME = FolderName::LONGEST;

    /** Why a folder or a file gets no row: its name. */
    public const NAME = 'name';

    /** ... a name which another row has in another spelling: the tables tell no capitals and no accents apart. */
    public const DUPLICATE = 'duplicate';

    /** ... a file of a kind the application does not show, by the ending of its name. */
    public const KIND = 'kind';

    /** ... a file whose content is no image, whatever its name says. */
    public const CONTENT = 'content';

    /** ... a video: the plugin makes no preview image of one yet. */
    public const VIDEO = 'video';

    /** ... a link: only what lies in the folder itself is read. */
    public const LINK = 'link';

    /** ... a folder inside the folder of an event. */
    public const FOLDER = 'folder';

    private bool $publish;

    private bool $prune;

    private bool $thumbnails;

    /**
     * @param bool $publish    publish the events a run adds, and the events it is told to publish
     * @param bool $prune      remove an event whose folder is gone, with its rows and its thumbnails
     * @param bool $thumbnails make the thumbnails of the images which lack them or changed
     */
    public function __construct(bool $publish = false, bool $prune = false, bool $thumbnails = true)
    {
        $this->publish = $publish;
        $this->prune = $prune;
        $this->thumbnails = $thumbnails;
    }

    /** The folder the folders of the events lie in, with a separator at its end. */
    public static function root(): string
    {
        return Container::paths()->images();
    }

    /**
     * Makes sure there is a folder for the folders of the events, with the empty page which
     * keeps a web server from listing it - the list would be the folder names of all events.
     * A site which never had an event has no such folder: it is made. A site whose tables
     * hold local events and whose folder is missing lost a disk, not its events - nothing is
     * made and nothing may be synced. The same holds for a folder which is there and which PHP
     * cannot list - its owner or its mode after a restore.
     *
     * @return string|null what is wrong; null when the folder is there
     */
    public function prepare(): ?string
    {
        $root = self::root();
        if (is_dir($root)) {
            if (@scandir($root) === false) {
                return Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_UNREADABLE');
            }
            if (!is_file($root . 'index.html')) {
                Security::writeIndexHtmlFile($root);
            }
            self::protect($root);

            return null;
        }

        $local = \count(array_filter(self::events(), static fn (array $event): bool => $event['local']));
        if ($local > 0) {
            return Container::translator()->plural('COM_EVENTGALLERY_FOLDERSYNC_ROOT_MISSING', $local, $root);
        }

        if (!Container::disk()->makeFolder($root)) {
            return Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_ROOT_NOT_MADE', $root);
        }
        Security::writeIndexHtmlFile($root);
        self::protect($root);

        return null;
    }

    /**
     * Whether the site keeps a web server from handing out the images as they were uploaded:
     * the option "Protect Files", which is on unless the site switched it off. Then every run
     * writes the files which deny a folder - `.htaccess` and `web.config` - into the folder of
     * the images (here) and into the folder of each event it syncs
     * (LocalFolder::syncDirectory()), as the sync and the upload of Joomla do. A web server
     * which reads neither file - nginx - hands the images out all the same; the system check
     * asks the site itself and says which it is (Admin\SystemCheck).
     */
    public static function protectsTheOriginals(): bool
    {
        return Main::getInstance()->getImage()->doUseHtaccessToProtectOriginalFiles();
    }

    /** The files which deny the folder of the images, where the site asks for them and one is missing. */
    private static function protect(string $root): void
    {
        if (!self::protectsTheOriginals()) {
            return;
        }
        if (!is_file($root . '.htaccess') || !is_file($root . 'web.config')) {
            Security::protectFolder($root);
        }
    }

    /**
     * What a run works on: the folders below the folder of the images, the folders of the
     * buckets of the S3 accounts which are no event yet (SyncApi::newFolders()) and the events in
     * the tables, each once, in the order of their names.
     *
     * @return array<int, array{name: string, folder: bool, id: int|null, local: bool, s3: bool, type: string, files: int, error?: string}>
     *         per name whether a folder of that name is there, the id of the event of that
     *         name, whether its images are local or on S3, the kind of its storage, and how many
     *         entries the folder holds (for a progress bar); a folder of a bucket which becomes no
     *         event, and an account whose bucket cannot be listed, with the sentence why
     */
    public function entries(): array
    {
        $entries = [];
        foreach (self::events() as $event) {
            $entries['n:' . $event['event']] = ['name' => $event['event'], 'folder' => false, 'id' => $event['id'], 'local' => $event['local'], 's3' => $event['s3'], 'type' => $event['type'], 'files' => 0];
        }

        $root = self::root();
        $listing = is_dir($root) ? @scandir($root) : [];
        if ($listing === false) {
            // an empty list would send every local event to gone(), and --prune would remove them
            throw new \RuntimeException(esc_html(Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_UNREADABLE')));
        }
        foreach ($listing as $name) {
            $name = (string) $name;
            // a link is named, a file beside the folders is not: the empty page lies here
            if ($name === '.' || $name === '..' || (!is_dir($root . $name) && !is_link($root . $name))) {
                continue;
            }

            $entries['n:' . $name] ??= ['name' => $name, 'folder' => false, 'id' => null, 'local' => true, 's3' => false, 'type' => '', 'files' => 0];
            $entries['n:' . $name]['folder'] = true;
            $entries['n:' . $name]['files'] = is_link($root . $name) ? 0 : max(0, \count(@scandir($root . $name) ?: []) - 2);
        }

        foreach (SyncApi::newFolders() as $new) {
            if ((int) $new->getFoldertype() !== FolderType::S3) {
                continue;
            }
            $name = (string) $new->getFolderName();
            $error = $new->getError() ?? ($new->isSkipped() ? Container::translator()->t('COM_EVENTGALLERY_SYNC_SKIPPED', $name) : null);
            $entry = ['name' => $name, 'folder' => false, 'id' => null, 'local' => false, 's3' => true, 'type' => 's3', 'files' => 0];
            if ($error !== null) {
                // an account whose bucket cannot be listed is named by the account: a key of its own
                $entries['e:' . $name . ':' . \count($entries)] = $entry + ['error' => (string) $error];
            } else {
                // a folder of that name below the folder of the images is the event of that name
                $entries['n:' . $name] ??= $entry;
            }
        }

        ksort($entries, SORT_STRING);

        return array_values($entries);
    }

    /**
     * Works on one entry of entries(): makes an event of a new folder, brings the rows of an
     * event in step with its folder, or says why it did neither.
     *
     * @param array{name: string, folder: bool, id: int|null, local: bool, type: string} $entry
     * @param bool          $named the run was asked for this entry by its name: --publish then
     *                             also publishes an event which was there
     * @param callable|null $each  fn (string $file, string $outcome, string $message): void, called
     *                             for every file of the folder which was looked at - $outcome is
     *                             'image', SKIPPED or FAILED
     *
     * @return array{event: string, status: string, published: string, images: int|string, added: int, changed: int, removed: int, skipped: int, thumbnails: int, failed: int, note: string}
     */
    public function entry(array $entry, bool $named = false, ?callable $each = null): array
    {
        $name = (string) $entry['name'];
        $result = [
            'event' => self::printable($name), 'status' => self::FAILED, 'published' => '-', 'images' => '-',
            'added' => 0, 'changed' => 0, 'removed' => 0, 'skipped' => 0, 'thumbnails' => 0, 'failed' => 0, 'note' => '-',
        ];

        try {
            if ($entry['s3'] ?? false) {
                return $this->bucket($entry, $result, $named, $each);
            }

            if ($entry['id'] !== null && !$entry['local']) {
                $result['status'] = self::NOT_LOCAL;
                $result['note'] = Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_NOT_LOCAL', $entry['type']);

                return $result;
            }

            if ($entry['id'] !== null && !$entry['folder']) {
                return $this->gone($entry, $result);
            }

            $status = self::SYNCED;
            if ($entry['id'] === null) {
                $refused = self::refusedFolder($name);
                if ($refused !== null) {
                    $result['status'] = self::SKIPPED;
                    $result['note'] = Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_NO_EVENT', $refused[1]);

                    return $result;
                }

                LocalFolder::addNewFolder($name, $this->publish);
                FolderFactory::clear();
                if (self::event($name) === null) {
                    $result['failed']++;
                    $result['note'] = Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_NOT_STORED');

                    return $result;
                }
                $status = self::ADDED;
            }

            $result = $this->images($name, $result, $each);
            $result['status'] = $status;
            if ($result['added'] + $result['changed'] + $result['removed'] > 0) {
                // an event is in a sitemap while it has an image: a kept sitemap is an old one
                Sitemaps::changed();
            }

            $event = self::event($name);
            if ($event !== null && $this->publish && $named && !$event['published']) {
                // stored as every change of an event is: by the rules of its record
                Container::records()->save('Folder', ['id' => $event['id'], 'published' => 1]);
                $event = self::event($name);
            }
            $result['published'] = $event !== null && $event['published'] ? 'yes' : 'no';
        } catch (\Throwable $error) {
            // One folder must not end the run: a folder which cannot be read, a statement the
            // database refuses - and an Error, which a class that is not in the plugin ends in.
            $result['status'] = self::FAILED;
            $result['failed']++;
            $result['note'] = $error->getMessage() !== '' ? $error->getMessage() : \get_class($error);
            FolderFactory::clear();
        }

        return $result;
    }

    /**
     * An event on S3, or a folder of a bucket which is no event yet: the sync of Sync Database
     * (SyncApi::syncEvent(), with the test of the plugin by the name of an object), the sync of
     * each image whose object is new or changed (SyncApi::syncFile(), which downloads it), and
     * the thumbnails in the bucket: made again for a changed image, made for every image which
     * lacks one (ThumbnailGenerator). An event whose folder in the bucket is empty is
     * unpublished, as on Joomla, and kept.
     *
     * @param array{name: string, id: int|null, error?: string} $entry
     * @param array<string, mixed>                             $result
     *
     * @return array<string, mixed>
     */
    private function bucket(array $entry, array $result, bool $named, ?callable $each): array
    {
        $name = (string) $entry['name'];
        $translator = Container::translator();
        if (isset($entry['error'])) {
            $result['status'] = self::SKIPPED;
            $result['note'] = $entry['error'];

            return $result;
        }

        $files = FileFactory::getInstance();
        $before = array_map('strval', $files->getFileNames($name));

        $refused = [];
        $synced = (new SyncApi(static function (string $folder, string $file) use (&$refused): ?string {
            $reason = self::refusedRemoteFile($file);
            if ($reason !== null) {
                $refused[$file] = $reason[1];
            }

            return $reason[1] ?? null;
        }))->syncEvent($name, FolderType::S3, self::protectsTheOriginals(), $this->publish);
        FolderFactory::clear();

        if ($synced['status'] === 'failed' || ($synced['status'] === 'missing' && $entry['id'] === null)) {
            $result['failed']++;
            $result['note'] = ($synced['error'] ?? '') !== '' ? (string) $synced['error'] : $translator->t('COM_EVENTGALLERY_FOLDERSYNC_NOT_STORED');

            return $result;
        }
        if ($synced['status'] === 'nosync') {
            $result['failed']++;
            $result['note'] = $translator->t('COM_EVENTGALLERY_FIELD_FOLDERTYPE_S3_ACCOUNT_MISSING');

            return $result;
        }
        if ($synced['status'] === 'unpublished' || $synced['status'] === 'missing') {
            if ($synced['status'] === 'unpublished') {
                Sitemaps::changed();
            }
            $result['status'] = self::MISSING;
            $result['published'] = 'no';
            $result['images'] = \count($before);
            $result['note'] = $translator->t($synced['status'] === 'unpublished' ? 'COM_EVENTGALLERY_SYNC_UNPUBLISHED' : 'COM_EVENTGALLERY_SYNC_FOLDER_MISSING', self::printable($name));

            return $result;
        }

        // what got no row: the objects the test refused, file by file, and in its sentence what
        // the shared sync left out itself - a name a row has in another spelling
        $said = [];
        foreach ($refused as $file => $reason) {
            $said[] = '"' . self::printable((string) $file) . '" - ' . $reason;
            if ($each !== null) {
                $each(self::printable((string) $file), self::SKIPPED, $reason);
            }
        }
        $others = \array_slice((array) ($synced['notes'] ?? []), 0, max(0, \count((array) ($synced['notes'] ?? [])) - \count($refused)));
        $said = array_merge($said, $others);
        $result['skipped'] = \count($said);
        self::logSkipped($name, $said);

        $after = array_map('strval', $files->getFileNames($name));
        $added = array_diff($after, $before);
        $result['images'] = \count($after);
        $result['added'] = \count($added);
        $result['removed'] = \count(array_diff($before, $after));

        // the images whose object is new or changed: their size and metadata, read from the original
        $changed = [];
        foreach ((array) $synced['files'] as $file) {
            $file = (string) $file;
            // a row which is a video, written by another edition, is left as it is (image())
            if (self::isVideo($file, '')) {
                continue;
            }
            $one = SyncApi::syncFile($name, $file);
            $failed = $one['sync'] === 'failed' || $one['error'] !== '';
            $result['failed'] += $failed ? 1 : 0;
            if (!$failed && !\in_array($file, $added, true)) {
                $changed[] = $file;
            }
            if ($each !== null) {
                $each(self::printable($file), $failed ? self::FAILED : 'image', $failed ? ($one['error'] !== '' ? $one['error'] : $translator->t('COM_EVENTGALLERY_FOLDERSYNC_IMAGE_FAILED')) : '');
            }
        }
        $result['changed'] = \count($changed);

        if ($this->thumbnails) {
            // the thumbnails of a changed image show what it was: made again, whatever the bucket holds
            $made = (new ThumbnailGenerator())->event($name, static function (string $file, string $outcome, string $message) use ($each): void {
                if ($each !== null && $outcome === ThumbnailGenerator::FAILED) {
                    $each(self::printable($file), self::FAILED, $message);
                }
            }, $changed);
            $result['thumbnails'] += $made['made'];
            $result['failed'] += $made['failed'];
        }

        if ($result['added'] + $result['changed'] + $result['removed'] > 0) {
            Sitemaps::changed();
        }
        if ($others !== []) {
            $result['note'] = implode(' ', $others);
        }

        $event = self::event($name);
        if ($event !== null && $this->publish && $named && !$event['published']) {
            Container::records()->save('Folder', ['id' => $event['id'], 'published' => 1]);
            $event = self::event($name);
        }
        $result['status'] = $entry['id'] === null ? self::ADDED : self::SYNCED;
        $result['published'] = $event !== null && $event['published'] ? 'yes' : 'no';

        return $result;
    }

    /**
     * An event whose folder is gone. A folder goes missing when somebody deleted it - and
     * when a disk is not mounted or a backup is half restored. So the event stays, with
     * everything a person wrote about it, unless the run was asked to remove such events:
     * then its thumbnails, the rows of its images and its row are removed. There is no
     * original left to delete.
     *
     * @param array{name: string, id: int|null} $entry
     * @param array<string, mixed>              $result
     *
     * @return array<string, mixed>
     */
    private function gone(array $entry, array $result): array
    {
        $name = (string) $entry['name'];
        $files = FileFactory::getInstance();
        $images = array_map('strval', $files->getFileNames($name));

        if (!$this->prune) {
            $result['status'] = self::MISSING;
            $result['images'] = \count($images);
            $result['published'] = self::event($name)['published'] ?? false ? 'yes' : 'no';
            $result['note'] = Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_GONE_KEPT');

            return $result;
        }

        foreach ($images as $image) {
            self::forgetThumbnails($name, $image);
        }

        $database = self::database();
        $query = $database->getQuery(true)
            ->delete($database->quoteName('#__eventgallery_file'))
            ->where($database->quoteName('folder') . ' = :folder')
            ->bind(':folder', $name);
        $database->setQuery($query)->execute();

        Container::records()->delete('Folder', (int) $entry['id']);
        FolderFactory::clear();

        $result['status'] = self::REMOVED;
        $result['images'] = 0;
        $result['removed'] = \count($images);
        $result['note'] = Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_GONE_REMOVED');

        return $result;
    }

    /**
     * Brings the rows of the images of an event in step with its folder, reads what each
     * image says about itself, and makes the thumbnails.
     *
     * @param array<string, mixed> $result
     *
     * @return array<string, mixed>
     */
    private function images(string $name, array $result, ?callable $each): array
    {
        $folder = self::root() . $name . DIRECTORY_SEPARATOR;
        $files = FileFactory::getInstance();
        $before = array_map('strval', $files->getFileNames($name));
        $known = array_fill_keys(array_map(static fn (string $file): string => 'n:' . $file, $before), true);

        $listing = @scandir($folder);
        if ($listing === false) {
            throw new \RuntimeException(esc_html(Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_UNREADABLE')));
        }

        // what the folder holds which gets no row, by name, before a row is written
        $refused = [];
        foreach ($listing as $file) {
            $file = (string) $file;
            if ($file === '.' || $file === '..' || Security::isProtectionFile($file) || isset($known['n:' . $file])) {
                continue;
            }
            $reason = self::refusedFile($folder, $file);
            if ($reason !== null) {
                $refused['n:' . $file] = $reason;
            }
        }

        // the thumbnails of an image whose file is gone go with its row, which the sync removes:
        // they are files a web server hands out
        foreach ($before as $file) {
            if (!is_file($folder . $file)) {
                self::forgetThumbnails($name, $file);
            }
        }

        // the row sync of Sync Database, with the test of the plugin as its filter
        $synced = SyncApi::syncRows($name, self::protectsTheOriginals(), static function (string $file) use ($refused): bool {
            return !isset($refused['n:' . $file]);
        });
        // A name a row of the event has in another spelling got no second row: the shared
        // sync asks the table, which decides what the same name is - it tells no capitals
        // apart - and says which files it left out (LocalFolder::rowOfTheSameName()).
        foreach ((array) ($synced['skipped'] ?? []) as $left) {
            $refused['n:' . $left['file']] = [self::DUPLICATE, Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_FILE_DUPLICATE', self::printable((string) $left['has']))];
        }

        $said = [];
        foreach ($refused as $key => $reason) {
            $result['skipped']++;
            $said[] = '"' . self::printable(substr((string) $key, 2)) . '" - ' . $reason[1];
            if ($each !== null) {
                $each(self::printable(substr((string) $key, 2)), self::SKIPPED, $reason[1]);
            }
        }
        self::logSkipped($name, $said);

        $after = array_map('strval', (array) ($synced['files'] ?? []));
        sort($after, SORT_STRING);
        $result['images'] = \count($after);
        $result['added'] = \count(array_diff($after, $before));
        $result['removed'] = \count(array_diff($before, $after));

        foreach ($after as $file) {
            [$outcome, $message, $changed, $made] = $this->image($name, $file);
            $result['changed'] += $changed ? 1 : 0;
            $result['thumbnails'] += $made ? 1 : 0;
            $result['failed'] += $outcome === self::FAILED ? 1 : 0;
            if ($each !== null) {
                $each($file, $outcome, $message);
            }
        }

        return $result;
    }

    /**
     * Writes the files of an event which got no row into the log of Event Gallery, with the
     * reason of each: one entry per event and run, so that a folder with a hundred such files
     * does not push everything else out of a log which keeps a hundred entries. A site owner
     * who was not at the terminal - a run of a host's scheduler - finds there which images a
     * page does not show, and why. An entry never stops the sync.
     *
     * @param string[] $said per file its printable name and the sentence of its reason
     */
    private static function logSkipped(string $event, array $said): void
    {
        if ($said === []) {
            return;
        }

        try {
            Container::logger()->log(
                LoggerInterface::GENERAL,
                LoggerInterface::WARNING,
                Container::translator()->plural('COM_EVENTGALLERY_FOLDERSYNC_SKIPPED_LOG', \count($said), self::printable($event), implode('; ', $said))
            );
        } catch (\Throwable $unwritten) {
            // the result of the run says it as well
        }
    }

    /**
     * One image which has a row: what it says about itself is read into the row, and its
     * thumbnails are made where they are missing or older than the image.
     *
     * @return array{0: string, 1: string, 2: bool, 3: bool} 'image' or FAILED, what was wrong,
     *         whether the image was newer than its thumbnails, whether thumbnails were made
     */
    private function image(string $folder, string $file): array
    {
        $files = FileFactory::getInstance();

        try {
            $image = $files->getFile($folder, $file);
            if (!$image instanceof File) {
                return [self::FAILED, Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_IMAGE_GONE'), false, false];
            }

            // A row which is a video is one another edition wrote: its size is asked of a class
            // which is not in the plugin. A row whose file is gone is one whose file went
            // while the run was at work. Both are left as they are, and the thumbnails say so.
            // The sync of one image is the one of Sync Database, which says what it threw - a
            // failure whose message is empty is a failure all the same.
            if (!Plugin::leavesOut($image) && is_file(self::root() . $folder . DIRECTORY_SEPARATOR . $file)) {
                $synced = SyncApi::syncFile($folder, $file);
                if ($synced['sync'] === 'failed' || $synced['error'] !== '') {
                    return [self::FAILED, $synced['error'] !== '' ? $synced['error'] : Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_IMAGE_FAILED'), false, false];
                }
            }

            if (!$this->thumbnails) {
                return ['image', '', false, false];
            }

            // the row as the sync left it: the thumbnails are made of what it says
            $files->clearCache($folder, $file);
            $image = $files->getFile($folder, $file);
            $changed = $image instanceof File && ThumbnailGenerator::isOlderThanItsImage($image);
            [$outcome, $message] = (new ThumbnailGenerator($changed))->image($folder, $file);

            if ($outcome === ThumbnailGenerator::FAILED || $outcome === ThumbnailGenerator::MISSING) {
                return [self::FAILED, $message, $changed, false];
            }

            return ['image', '', $changed && $outcome === ThumbnailGenerator::MADE, $outcome === ThumbnailGenerator::MADE];
        } catch (\Throwable $error) {
            return [self::FAILED, $error->getMessage() !== '' ? $error->getMessage() : \get_class($error), false, false];
        } finally {
            $files->clearCache($folder, $file);
        }
    }

    /**
     * Why a folder becomes no event, or null when it may.
     *
     * @return array{0: string, 1: string}|null the reason and its sentence
     */
    public static function refusedFolder(string $name): ?array
    {
        if (is_link(self::root() . $name)) {
            return [self::LINK, Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_FOLDER_LINK')];
        }

        // the names Joomla holds and can show (Folder\FolderName), said as Joomla says them
        $wrong = FolderName::refusal($name);
        if ($wrong !== null) {
            return [self::NAME, NameRefusal::sentence($wrong, $name, true)];
        }

        // Asked of the table, which decides what the same name is: it tells no capitals and no
        // accents apart, nor a letter with its accent from the two characters which write it.
        // Two folders a table - or a disk which folds names - takes for one are one event.
        $database = self::database();
        $query = $database->getQuery(true)
            ->select($database->quoteName('folder'))
            ->from($database->quoteName('#__eventgallery_folder'))
            ->where($database->quoteName('folder') . ' = :folder')
            ->bind(':folder', $name);
        $other = $database->setQuery($query)->loadResult();
        if ($other !== null) {
            return [self::DUPLICATE, Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_FOLDER_DUPLICATE', self::printable((string) $other))];
        }

        return null;
    }

    /**
     * Why a file of the folder of an event gets no row, or null when it may - but for the
     * question whether a row has its name in another spelling, which is asked when the row is
     * written.
     *
     * @return array{0: string, 1: string}|null the reason and its sentence
     */
    public static function refusedFile(string $folder, string $file): ?array
    {
        $path = $folder . $file;

        if (is_link($path)) {
            return [self::LINK, Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_FILE_LINK')];
        }
        if (is_dir($path)) {
            return [self::FOLDER, Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_FILE_FOLDER')];
        }
        if (!is_file($path)) {
            return [self::CONTENT, Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_FILE_NO_FILE')];
        }

        $wrong = FileName::refusal($file);
        if ($wrong !== null) {
            return [self::NAME, NameRefusal::sentence($wrong, $file, false)];
        }

        if (!LocalFolder::isShown($file)) {
            return [self::KIND, Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_FILE_KIND')];
        }

        // by its content: the ending is what somebody called it
        $kind = (string) @(new MediaHelper())->getMimeType($path, true);
        if (self::isVideo($file, $kind)) {
            return [self::VIDEO, Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_FILE_VIDEO')];
        }
        // Only where the plugin takes videos (isVideo()): a video is a file which ends as one and is
        // one. A video under the name of an image, and an image under the name of a video, are refused.
        $namedVideo = strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'mp4';
        if ($namedVideo && str_starts_with($kind, 'video/')) {
            return null;
        }
        if ($namedVideo || !\in_array($kind, COM_EVENTGALLERY_ALLOWED_MIME_TYPES, true) || @getimagesize($path) === false) {
            return [self::CONTENT, Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_FILE_CONTENT')];
        }

        return null;
    }

    /**
     * Why an object of the folder of an event on S3 gets no row, or null when it may: by its
     * name, as there is no file here to read - a name which is no name of a file, and a video.
     * The shared sync takes only what ends as an image or a video.
     *
     * @return array{0: string, 1: string}|null the reason and its sentence
     */
    public static function refusedRemoteFile(string $file): ?array
    {
        $wrong = FileName::refusal($file);
        if ($wrong !== null) {
            return [self::NAME, NameRefusal::sentence($wrong, $file, false)];
        }
        if (self::isVideo($file, '')) {
            return [self::VIDEO, Container::translator()->t('COM_EVENTGALLERY_FOLDERSYNC_FILE_VIDEO')];
        }

        return null;
    }

    /**
     * Whether a file is a video the plugin leaves out: by its ending, or by the kind its content
     * says (MediaHelper::getMimeType()), whatever its ending says. Never where the plugin takes
     * videos (Plugin::showsVideos(), the paid plugin).
     */
    public static function isVideo(string $file, string $kind): bool
    {
        return !Plugin::showsVideos() && (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'mp4' || str_starts_with($kind, 'video/'));
    }

    /**
     * A name as a terminal, a log and a JSON document take it: without the characters which
     * move a cursor, turn a text around or are no text at all, and not longer than a line.
     */
    public static function printable(string $name): string
    {
        $name = preg_match('//u', $name) === 1
            ? (string) preg_replace('/[\p{C}\p{Zl}\p{Zp}]/u', '?', $name)
            : (string) preg_replace('/[^\x20-\x7E]/', '?', $name);

        return \strlen($name) > 160 ? substr((string) preg_replace('/[^\x20-\x7E]/', '?', $name), 0, 157) . '...' : $name;
    }

    /**
     * The events in the tables, by their folder names.
     *
     * @return array<int, array{event: string, id: int, type: string, local: bool, s3: bool, published: bool}>
     */
    public static function events(): array
    {
        $database = self::database();
        $query = $database->getQuery(true)
            ->select($database->quoteName(['id', 'folder', 'foldertypeid', 'published']))
            ->from($database->quoteName('#__eventgallery_folder'))
            ->order($database->quoteName('folder'));

        $events = [];
        foreach ($database->setQuery($query)->loadObjectList() as $row) {
            $type = FolderTypeFactory::getInstance()->getFolderTypeById((int) $row->foldertypeid);
            $events[] = [
                'event' => (string) $row->folder, 'id' => (int) $row->id, 'type' => (string) $type->getName(),
                // an event on S3 is synced as one where the plugin has the class of its folder: the
                // free zip leaves S3 out, and the event is not local then, as one on Flickr
                'local' => (int) $type->getId() === LocalFolder::ID,
                's3' => (int) $type->getId() === FolderType::S3 && class_exists(ltrim((string) $type->getFolderHandlerClassname(), '\\')),
                'published' => (int) $row->published === 1,
            ];
        }

        return $events;
    }

    /**
     * The event of a folder name, letter for letter - the tables answer a name in every
     * spelling.
     *
     * @return array{event: string, id: int, type: string, local: bool, s3: bool, published: bool}|null
     */
    private static function event(string $name): ?array
    {
        foreach (self::events() as $event) {
            if ($event['event'] === $name) {
                return $event;
            }
        }

        return null;
    }

    /** Deletes the thumbnail files of an image which has a row. Whatever it throws, the sync goes on. */
    private static function forgetThumbnails(string $folder, string $file): void
    {
        $files = FileFactory::getInstance();
        try {
            $image = $files->getFile($folder, $file);
            if ($image instanceof File && !Plugin::leavesOut($image)) {
                $image->deleteThumbnails();
            }
        } catch (\Throwable $error) {
            // a thumbnail which stays is a file nobody links
        } finally {
            $files->clearCache($folder, $file);
        }
    }

    private static function database(): DatabaseInterface
    {
        return Container::get(DatabaseInterface::class);
    }
}
