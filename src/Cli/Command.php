<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Cli;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderTypeFactory;
use Svenbluege\Eventgallery\WordPress\Admin\SystemCheck;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressLogger;
use Svenbluege\Eventgallery\WordPress\Plugin;
use Svenbluege\Eventgallery\WordPress\Sync\FolderSync;
use Svenbluege\Eventgallery\WordPress\Thumbnails\ThumbnailGenerator;

defined('ABSPATH') || exit;

/**
 * Looks after Event Gallery from the command line.
 *
 * The command of the shell, `wp eventgallery`: what a site owner or a host is asked to run
 * when something does not work, and what a deployment runs after an update. It shows what
 * the backend shows - the system check, the state of the tables, the logs - and what no
 * screen shows yet, the events in the tables -, and does the three things no screen does yet:
 * trying an installation of the tables again which failed, making events of the folders of
 * images below the upload folder (the sync), and making the thumbnail files of the local
 * events, which a gallery shows.
 * The texts are English and not translated, as those of WP-CLI itself.
 */
final class Command
{
    /**
     * Shows what Event Gallery needs from the site, and whether the site has it.
     *
     * The rows of the page "System Check" in the backend, each with its id, in the words of the
     * language files of the backend (Admin\SystemCheck::rows()). Ends with an error when a row is
     * not OK.
     *
     * ## OPTIONS
     *
     * [--format=<format>]
     * : How to print the rows.
     * ---
     * default: table
     * options:
     *   - table
     *   - json
     *   - csv
     *   - yaml
     * ---
     *
     * ## EXAMPLES
     *
     *     wp eventgallery status
     *
     * @param string[]              $args
     * @param array<string, string> $assoc
     */
    public function status(array $args, array $assoc): void
    {
        $rows = [];
        $failed = 0;
        foreach (SystemCheck::rows() as $row) {
            $rows[] = ['id' => $row['id'], 'check' => $row['label'], 'found' => $row['value'], 'result' => $row['ok'] ? 'OK' : 'Missing'];
            $failed += $row['ok'] ? 0 : 1;
        }

        \WP_CLI\Utils\format_items($assoc['format'] ?? 'table', $rows, ['id', 'check', 'found', 'result']);

        if ($failed > 0) {
            \WP_CLI::error('Something Event Gallery needs is missing: ' . $failed . ' of ' . \count($rows) . ' checks failed.');
        }
    }

    /**
     * Shows how the tables of Event Gallery stand, or tries their installation again.
     *
     * The plugin creates and updates its tables when it starts. When that fails, it writes
     * the reason down and does not try again with every request; --retry forgets the
     * failure and tries now. Ends with an error when the tables are not as this version of
     * the plugin needs them.
     *
     * ## OPTIONS
     *
     * [--retry]
     * : Try the installation or the update of the tables again.
     *
     * [--format=<format>]
     * : How to print the state.
     * ---
     * default: table
     * options:
     *   - table
     *   - json
     *   - csv
     *   - yaml
     * ---
     *
     * ## EXAMPLES
     *
     *     wp eventgallery tables
     *     wp eventgallery tables --retry
     *
     * @param string[]              $args
     * @param array<string, string> $assoc
     */
    public function tables(array $args, array $assoc): void
    {
        $schema = Plugin::schema();

        if (!empty($assoc['retry'])) {
            $schema->retry();
            $schema->ensure();
        }

        $state = $schema->state();

        \WP_CLI\Utils\format_items($assoc['format'] ?? 'table', [[
            'needed' => $state['wanted'],
            'installed' => $state['version'] === '' ? '-' : $state['version'],
            'tables' => $state['tables'],
            'missing' => $state['missing'] === [] ? '-' : implode(', ', $state['missing']),
            'error' => $state['error'] === '' ? '-' : $state['error'],
        ]], ['needed', 'installed', 'tables', 'missing', 'error']);

        if ($state['error'] !== '') {
            \WP_CLI::error('The tables could not be installed or updated: ' . $state['error']);
        }
        if ($state['missing'] !== [] || $state['version'] !== $state['wanted']) {
            \WP_CLI::error('The tables are not as this version of Event Gallery needs them.');
        }

        \WP_CLI::success('The tables have the version ' . $state['wanted'] . '.');
    }

    /**
     * Shows what Event Gallery wrote down about its work.
     *
     * The last entries of the logs, the oldest first: an order mail which could not be
     * sent, a search index which was not updated. The times are UTC.
     *
     * ## OPTIONS
     *
     * [<log>]
     * : The name of one log, for example "general" or "order". Without it the entries of
     * all logs.
     *
     * [--format=<format>]
     * : How to print the entries.
     * ---
     * default: table
     * options:
     *   - table
     *   - json
     *   - csv
     *   - yaml
     * ---
     *
     * ## EXAMPLES
     *
     *     wp eventgallery log
     *     wp eventgallery log order --format=json
     *
     * @param string[]              $args
     * @param array<string, string> $assoc
     */
    public function log(array $args, array $assoc): void
    {
        $logger = Container::logger();
        if (!$logger instanceof WordPressLogger) {
            \WP_CLI::error('The logs of this site are not kept by Event Gallery.');
        }

        $rows = [];
        foreach (isset($args[0]) ? [$args[0]] : $logger->logs() as $log) {
            foreach ($logger->entries($log) as $entry) {
                $rows[] = [
                    'time' => gmdate('Y-m-d H:i:s', (int) ($entry['time'] ?? 0)),
                    'log' => $log,
                    'level' => (string) ($entry['level'] ?? ''),
                    'message' => (string) ($entry['message'] ?? ''),
                ];
            }
        }

        // the entries of several logs in the order they were written
        usort($rows, static fn (array $a, array $b): int => strcmp($a['time'], $b['time']));

        \WP_CLI\Utils\format_items($assoc['format'] ?? 'table', $rows, ['time', 'log', 'level', 'message']);
    }

    /**
     * Lists the events in the tables of Event Gallery.
     *
     * Every event with its folder name, its name, the kind of its storage, the number of its
     * published images, whether it is published, and whether a page may show it to
     * everybody: "yes", or why not - "locked" (it has a password), "not_visible" (it is
     * limited to user groups), "not_published". The events are read the way a gallery reads
     * them. An event whose kind of storage this plugin cannot read yet is listed with that
     * note.
     *
     * ## OPTIONS
     *
     * [--format=<format>]
     * : How to print the events.
     * ---
     * default: table
     * options:
     *   - table
     *   - json
     *   - csv
     *   - yaml
     * ---
     *
     * ## EXAMPLES
     *
     *     wp eventgallery events
     *     wp eventgallery events --format=json
     *
     * @param string[]              $args
     * @param array<string, string> $assoc
     */
    public function events(array $args, array $assoc): void
    {
        $database = Plugin::database();
        $query = $database->getQuery(true)
            ->select($database->quoteName(['folder', 'foldertypeid']))
            ->from($database->quoteName('#__eventgallery_folder'))
            ->order($database->quoteName('folder'));

        $access = ImageAccess::getInstance();
        $rows = [];
        foreach ($database->setQuery($query)->loadObjectList() as $row) {
            $type = FolderTypeFactory::getInstance()->getFolderTypeById((int) $row->foldertypeid);
            try {
                $event = FolderFactory::getInstance()->getFolder((string) $row->folder);
                $shown = $access->canShowInArticle($event);
                $rows[] = [
                    'event' => $event->getFolderName(),
                    'name' => wp_strip_all_tags((string) $event->getDisplayName()),
                    'type' => $type->getName(),
                    'images' => (int) $event->getFileCount(),
                    'published' => $event->isPublished() ? 'yes' : 'no',
                    'shown' => $shown->allowed ? 'yes' : (string) $shown->reason?->value,
                ];
            } catch (\Error $error) {
                // the class of an event which lies on Flickr or on a shared page is not in
                // the plugin yet; any other error is one
                if (Plugin::notInThePlugin($error) === null) {
                    throw $error;
                }
                $rows[] = [
                    'event' => (string) $row->folder,
                    'name' => '-',
                    'type' => $type->getName(),
                    'images' => '-',
                    'published' => '-',
                    'shown' => 'no: this plugin cannot read events of the type ' . $type->getName(),
                ];
            }
        }

        \WP_CLI\Utils\format_items($assoc['format'] ?? 'table', $rows, ['event', 'name', 'type', 'images', 'published', 'shown']);
    }

    /**
     * Makes the thumbnails of the local events.
     *
     * A gallery shows the images of a local event as thumbnail files below
     * the upload folder (eventgallery_generated/<event>). This makes the files
     * of every image which lacks one of its sizes, one image at a time. It can
     * be run again at any time and picks up where a run was interrupted.
     *
     * Per event it prints the number of images, for how many the thumbnails
     * were made ("made") or were there already ("existing"), and how many were
     * left out: videos, images whose file is missing in the folder of the
     * event ("missing") and images no thumbnail could be made of ("failed").
     * For each of the last two a warning names the image and the reason. An
     * event whose images lie elsewhere is named and left alone. Ends with an error when an image failed.
     *
     * ## OPTIONS
     *
     * [<event>...]
     * : The folder names of the events, as "wp eventgallery events" lists
     * them. Without one all local events.
     *
     * [--force]
     * : Make the thumbnails of every image again, also where they exist.
     *
     * [--format=<format>]
     * : How to print the events.
     * ---
     * default: table
     * options:
     *   - table
     *   - json
     *   - csv
     *   - yaml
     * ---
     *
     * ## EXAMPLES
     *
     *     wp eventgallery thumbnails
     *     wp eventgallery thumbnails wedding-2026 --force
     *     wp eventgallery thumbnails --format=json
     *
     * @param string[]              $args
     * @param array<string, string> $assoc
     */
    public function thumbnails(array $args, array $assoc): void
    {
        $format = $assoc['format'] ?? 'table';
        $generator = new ThumbnailGenerator(!empty($assoc['force']));

        $events = ThumbnailGenerator::events();
        if ($args !== []) {
            $unknown = array_values(array_diff($args, array_column($events, 'event')));
            if ($unknown !== []) {
                \WP_CLI::error('There is no event ' . implode(', ', $unknown) . '. "wp eventgallery events" lists the events.');
            }
            $events = array_values(array_filter($events, static fn (array $event): bool => \in_array($event['event'], $args, true)));
        }

        // a bar for a person at a terminal; WP-CLI draws none into a pipe, and none is asked for beside another format
        $progress = null;
        if ($format === 'table') {
            $images = 0;
            foreach ($events as $event) {
                $images += $event['taken'] ? \count($generator->images($event['event'])) : 0;
            }
            $progress = \WP_CLI\Utils\make_progress_bar('Making thumbnails', $images);
        }

        $rows = [];
        $made = 0;
        $failed = 0;
        foreach ($events as $event) {
            if (!$event['taken']) {
                $rows[] = [
                    'event' => $event['event'], 'images' => '-', 'made' => '-', 'existing' => '-', 'videos' => '-', 'missing' => '-', 'failed' => '-',
                    'note' => 'left alone: this plugin cannot read events of the type ' . $event['type'],
                ];
                continue;
            }

            $result = $generator->event($event['event'], static function (string $file, string $outcome, string $message) use ($event, $progress): void {
                if ($outcome === ThumbnailGenerator::FAILED || $outcome === ThumbnailGenerator::MISSING) {
                    \WP_CLI::warning($event['event'] . '/' . $file . ': ' . $message);
                }
                if ($progress !== null) {
                    $progress->tick();
                }
            });

            $made += $result['made'];
            $failed += $result['failed'];
            $rows[] = [
                'event' => $result['event'], 'images' => $result['images'], 'made' => $result['made'], 'existing' => $result['existing'],
                'videos' => $result['videos'], 'missing' => $result['missing'], 'failed' => $result['failed'],
                'note' => $result['videos'] > 0 ? 'videos are left out: videos are a feature of Event Gallery Extended' : '-',
            ];
        }

        if ($progress !== null) {
            $progress->finish();
        }

        \WP_CLI\Utils\format_items($format, $rows, ['event', 'images', 'made', 'existing', 'videos', 'missing', 'failed', 'note']);

        if ($failed > 0) {
            \WP_CLI::error('No thumbnails could be made of ' . $failed . ($failed === 1 ? ' image.' : ' images.'));
        }
        // a line for a person; another format is read by a program, which the line would be in the way of
        if ($format === 'table') {
            \WP_CLI::success('The thumbnails of ' . $made . ($made === 1 ? ' image were made.' : ' images were made.'));
        }
    }

    /**
     * Makes events of the folders of images, and keeps them in step.
     *
     * Put a folder per event into the folder "eventgallery" below the upload
     * folder of the site (wp-content/uploads/eventgallery/<event>/), by SFTP
     * or a file manager, and run this. Every folder which is no event yet
     * becomes one, named after its folder. Every image of a local event which
     * has no row yet gets one, with its size and what its camera wrote into
     * it; the row of an image whose file is gone is removed, with its
     * thumbnails. Then the thumbnails of the images which lack them, or whose
     * file is newer than they are, are made: a gallery shows nothing without
     * them. It can be run again at any time and picks up where a run was
     * interrupted. It never deletes or changes a file in a folder of images.
     * It adds three small files of its own to a folder: an empty index.html,
     * which keeps a web server from listing the folder, and .htaccess and
     * web.config, which keep Apache, LiteSpeed and IIS from handing out the
     * images as they were uploaded - unless the option
     * use_htacces_to_protect_original_files is switched off ("wp eventgallery
     * option"). nginx reads neither file: "wp eventgallery status" says
     * whether the images of this site can be read by their address.
     *
     * A new event is not published: no page shows it. --publish publishes the
     * events a run adds - and, when events are named, those of them which are
     * not published yet. The shortcode is [eventgallery event="<folder>"].
     *
     * Per event it prints what became of it ("added", "synced"; "skipped": a
     * folder no event was made of; "missing": an event whose folder is gone,
     * which is kept unless --prune is given; "removed"; "left alone": an event
     * whose images lie elsewhere; "failed"), whether it is published, and the
     * numbers of its images: all, added, changed (the file is newer than its
     * thumbnails), removed, skipped (files which got no row), thumbnails
     * (images whose thumbnails were made) and failed. A warning names every
     * file which was skipped or failed, with the reason.
     *
     * What gets no row: a folder or a file whose name holds a backslash, a
     * colon, two dots in a row, a control character, < or >, or a character
     * reference like &amp; - every other name is taken as it is, with its
     * blanks, commas, round brackets and umlauts -; a folder whose name holds
     * a square bracket or starts or ends with a dot or a blank; a name which is longer than 125 characters, or which
     * another event or image has in another spelling; a file which is no
     * JPEG, PNG, GIF or WebP image by its content; a video; a link; a folder
     * inside an event. Rename such a folder or file and run the command
     * again. The files which got no row are also written into the log
     * ("wp eventgallery log"). Ends with an error when a folder or an image
     * failed.
     *
     * ## OPTIONS
     *
     * [<folder>...]
     * : The names of folders or events. Without one every folder and every
     * local event.
     *
     * [--publish]
     * : Publish the events which are added, and the named events.
     *
     * [--prune]
     * : Remove the events whose folder is gone, with the rows of their images
     * and their thumbnails. Without it such an event is kept and named.
     *
     * [--skip-thumbnails]
     * : Make no thumbnails. "wp eventgallery thumbnails" makes them later.
     *
     * [--format=<format>]
     * : How to print the events.
     * ---
     * default: table
     * options:
     *   - table
     *   - json
     *   - csv
     *   - yaml
     * ---
     *
     * ## EXAMPLES
     *
     *     wp eventgallery sync
     *     wp eventgallery sync wedding-2026 --publish
     *     wp eventgallery sync --prune --format=json
     *
     * @param string[]              $args
     * @param array<string, string> $assoc
     */
    public function sync(array $args, array $assoc): void
    {
        $format = $assoc['format'] ?? 'table';
        $sync = new FolderSync(!empty($assoc['publish']), !empty($assoc['prune']), empty($assoc['skip-thumbnails']));

        $wrong = $sync->prepare();
        if ($wrong !== null) {
            \WP_CLI::error($wrong);
        }

        $entries = $sync->entries();
        if ($args !== []) {
            $unknown = array_values(array_diff($args, array_column($entries, 'name')));
            if ($unknown !== []) {
                \WP_CLI::error('There is no folder and no event ' . implode(', ', array_map([FolderSync::class, 'printable'], $unknown)) . ' in ' . FolderSync::root() . '.');
            }
            $entries = array_values(array_filter($entries, static fn (array $entry): bool => \in_array($entry['name'], $args, true)));
        }

        // a bar for a person at a terminal, file by file; WP-CLI draws none into a pipe
        $progress = $format === 'table' ? \WP_CLI\Utils\make_progress_bar('Syncing', (int) array_sum(array_column($entries, 'files'))) : null;

        $rows = [];
        $failed = 0;
        $added = [];
        foreach ($entries as $entry) {
            $seen = 0;
            $row = $sync->entry($entry, $args !== [], static function (string $file, string $outcome, string $message) use ($entry, $progress, &$seen): void {
                if ($outcome === FolderSync::SKIPPED) {
                    \WP_CLI::warning(FolderSync::printable($entry['name']) . '/' . $file . ': skipped - ' . $message);
                } elseif ($outcome === FolderSync::FAILED) {
                    \WP_CLI::warning(FolderSync::printable($entry['name']) . '/' . $file . ': ' . $message);
                }
                $seen++;
                if ($progress !== null && $seen <= $entry['files']) {
                    $progress->tick();
                }
            });

            // the files of the folder nobody reported: the empty page, a file which went meanwhile
            if ($progress !== null && $seen < $entry['files']) {
                $progress->tick($entry['files'] - $seen);
            }

            if ($row['status'] === FolderSync::FAILED || $row['status'] === FolderSync::SKIPPED) {
                \WP_CLI::warning($row['event'] . ': ' . $row['note']);
            }
            if ($row['status'] === FolderSync::ADDED && $row['published'] === 'no') {
                $added[] = $row['event'];
            }
            $failed += $row['failed'];
            $rows[] = $row;
        }

        if ($progress !== null) {
            $progress->finish();
        }

        \WP_CLI\Utils\format_items($format, $rows, ['event', 'status', 'published', 'images', 'added', 'changed', 'removed', 'skipped', 'thumbnails', 'failed', 'note']);

        if ($failed > 0) {
            \WP_CLI::error($failed . ($failed === 1 ? ' folder or image' : ' folders or images') . ' could not be synced.');
        }
        // lines for a person; another format is read by a program, which they would be in the way of
        if ($format === 'table') {
            if ($rows === []) {
                \WP_CLI::log('There is no folder in ' . FolderSync::root() . ' yet: put a folder of images per event there.');
            }
            if ($added !== []) {
                \WP_CLI::log('Not published, so no page shows ' . (\count($added) === 1 ? 'it' : 'them') . ' yet: ' . implode(', ', $added) . '. To publish: wp eventgallery sync ' . $added[0] . ' --publish');
            }
            \WP_CLI::success('The folders and the events are in step.');
        }
    }
}
