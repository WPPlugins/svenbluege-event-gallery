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
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Eventgallery\WordPress\Events\EventUpdate;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressGroups;
use Svenbluege\Eventgallery\WordPress\Plugin;
use Svenbluege\Eventgallery\WordPress\Sync\FolderSync;

defined('ABSPATH') || exit;

/**
 * Shows one event, and says what it is.
 *
 * `wp eventgallery event`: the name, the text, the password, the groups, the day and the
 * publishing of an event, set from the command line until the plugin has a screen for an
 * event (decision D27 of the WordPress plan). What is stored, and what is refused, are the
 * rules of Events\EventUpdate; this class reads the options, says what is wrong with them and
 * prints the event. The texts are English and not translated, as those of WP-CLI itself.
 */
final class EventCommand
{
    /** What is printed of an event: the columns of `wp eventgallery events`, and what this command sets. */
    private const COLUMNS = ['event', 'name', 'type', 'images', 'published', 'shown', 'password', 'groups', 'date'];

    /**
     * Sets the name, the text, the password, the groups, the day or the publishing of an event.
     *
     * Only what is named is changed. Without an option nothing is changed, and the event is
     * printed as it is. The images of the event, their thumbnails and its place among the
     * events are never touched.
     *
     * A name and a text are stored for one language, the language of the site unless
     * --language names another; the other languages keep theirs. A page in a language which
     * has no text of its own shows the text of the same language of another country, else the
     * one of the language of the site, else the first there is. A name is one line of words:
     * markup is taken out of it. A text may hold markup and is stored as WordPress stores the
     * content of a post: without scripts, styles, frames and the handlers of events. An empty
     * name or text takes the one of that language away.
     *
     * A password is stored as it is written; a visitor has to enter it to see the event.
     * --no-password takes the password away. An empty password is refused: a script whose
     * variable is empty would open the event.
     *
     * The groups are the names of roles of this site, separated by commas: only visitors who
     * are signed in with one of them see the event. Two words are no roles: "registered" is
     * everybody who is signed in, and "everybody" (or 1) is every visitor. --no-groups takes
     * the groups away: the default of the options decides then. What is no role of this site
     * is refused.
     *
     * Prints the event as "wp eventgallery events" does, with whether it has a password, its
     * groups and its day. The password itself is never printed.
     *
     * ## OPTIONS
     *
     * <folder>
     * : The folder name of the event, as "wp eventgallery events" lists it.
     *
     * [--name=<name>]
     * : The name of the event.
     *
     * [--text=<text>]
     * : The text of the event. It may hold markup.
     *
     * [--text-file=<file>]
     * : A file which holds the text of the event; "-" reads it from the standard input.
     *
     * [--language=<tag>]
     * : The language the name and the text are stored for, for example de-DE. Without it the
     * language of the site.
     *
     * [--password=<password>]
     * : The password of the event. --no-password takes it away.
     *
     * [--groups=<groups>]
     * : Who sees the event: names of roles, "registered", "everybody", separated by commas.
     * --no-groups takes the groups away.
     *
     * [--date=<date>]
     * : The day of the event, written as 2026-06-06. --no-date takes it away.
     *
     * [--publish]
     * : Publish the event.
     *
     * [--unpublish]
     * : Take the event back: no page shows it.
     *
     * [--format=<format>]
     * : How to print the event.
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
     *     wp eventgallery event update wedding-2026 --name="Anna & Ben" --date=2026-06-06 --publish
     *     wp eventgallery event update wedding-2026 --text-file=wedding.html --language=de-DE
     *     wp eventgallery event update wedding-2026 --password="rose garden"
     *     wp eventgallery event update wedding-2026 --no-password --groups=subscriber,editor
     *     wp eventgallery event update wedding-2026 --groups=registered --format=json
     *
     * @param string[]             $args
     * @param array<string, mixed> $assoc
     */
    public function update(array $args, array $assoc): void
    {
        $format = (string) ($assoc['format'] ?? 'table');
        $row = self::event((string) ($args[0] ?? ''));
        $tag = self::language($assoc);

        $columns = [];
        $notes = [];

        if (\array_key_exists('name', $assoc)) {
            $typed = self::typed($assoc, 'name');
            $name = EventUpdate::name($typed);
            if ($name === null) {
                \WP_CLI::error('--name is no text: it is not UTF-8.');
            }
            if (EventUpdate::filtered($typed, $name, true)) {
                $notes[] = 'A name is words without markup: its tags were taken out.';
            }
            $columns['description'] = EventUpdate::localized(isset($row->description) ? (string) $row->description : null, $tag, $name);
            if ($columns['description'] === null) {
                \WP_CLI::error('The name is too long: the names of all languages together hold ' . EventUpdate::LONGEST_TEXT . ' bytes.');
            }
            if ($columns['description'] === '') {
                $notes[] = 'The event has no name in any language now.';
            }
        }

        if (\array_key_exists('text', $assoc) && \array_key_exists('text-file', $assoc)) {
            \WP_CLI::error('--text and --text-file both name the text: give one of them.');
        }
        if (\array_key_exists('text', $assoc) || \array_key_exists('text-file', $assoc)) {
            $typed = \array_key_exists('text', $assoc) ? self::typed($assoc, 'text') : self::fromFile(self::typed($assoc, 'text-file'));
            $text = EventUpdate::text($typed);
            if ($text === null) {
                \WP_CLI::error('The text is no text: it is not UTF-8.');
            }
            if (EventUpdate::filtered($typed, $text, false)) {
                $notes[] = 'WordPress filtered the text as it filters the content of a post: something was taken out of it.';
            }
            $columns['text'] = EventUpdate::localized(isset($row->text) ? (string) $row->text : null, $tag, $text);
            if ($columns['text'] === null) {
                \WP_CLI::error('The text is too long: the texts of all languages together hold ' . EventUpdate::LONGEST_TEXT . ' bytes.');
            }
        }

        if (\array_key_exists('language', $assoc) && !isset($columns['description']) && !\array_key_exists('text', $columns)) {
            $notes[] = '--language says which language a name or a text is stored for; neither was given.';
        } elseif (\array_key_exists('language', $assoc) && !\in_array($tag, EventUpdate::languagesOfTheSite(), true)) {
            $notes[] = 'This site has no language ' . $tag . ' installed. The name and the text are stored for it all the same.';
        }

        if (\array_key_exists('password', $assoc)) {
            if ($assoc['password'] === false) {
                $columns['password'] = null;
            } else {
                $password = self::typed($assoc, 'password');
                $problem = EventUpdate::passwordProblem($password);
                if ($problem !== null) {
                    \WP_CLI::error('The password is refused: ' . $problem . '.' . ($password === '' ? ' To take the password of the event away: --no-password' : ''));
                }
                if (trim($password) !== $password) {
                    $notes[] = 'The password starts or ends with a blank, which a visitor has to type as well.';
                }
                $columns['password'] = $password;
            }
        }

        if (\array_key_exists('groups', $assoc)) {
            $columns['usergroupids'] = $assoc['groups'] === false ? '' : self::groups(self::typed($assoc, 'groups'), $notes);
        }

        if (\array_key_exists('date', $assoc)) {
            if ($assoc['date'] === false) {
                $columns['date'] = null;
            } else {
                $columns['date'] = EventUpdate::date(self::typed($assoc, 'date'));
                if ($columns['date'] === null) {
                    \WP_CLI::error('--date=' . FolderSync::printable(self::typed($assoc, 'date')) . ' is no day. Write it as 2026-06-06.');
                }
            }
        }

        $publish = !empty($assoc['publish']);
        $unpublish = !empty($assoc['unpublish']) || (\array_key_exists('publish', $assoc) && $assoc['publish'] === false);
        if ($publish && $unpublish) {
            \WP_CLI::error('--publish and --unpublish contradict each other.');
        }
        if ($publish || $unpublish) {
            $columns['published'] = $publish ? 1 : 0;
        }

        // everything is checked: now, and only now, the row is written - once
        $changed = EventUpdate::store($row, $columns);

        $after = EventUpdate::row((string) $row->folder) ?? $row;
        // everybody saw the event, and not everybody does now: a page a cache stored is still the open one
        if ($changed !== [] && self::isOpen($row) && !self::isOpen($after)) {
            $notes[] = 'A page cache may still hold pages of the event as everybody saw them: empty the page cache of the site.';
        }

        foreach ($notes as $note) {
            \WP_CLI::warning($note);
        }

        \WP_CLI\Utils\format_items($format, [self::printed($after, $tag)], self::COLUMNS);

        // a line for a person; another format is read by a program, which the line would be in the way of
        if ($format === 'table') {
            if ($columns === []) {
                \WP_CLI::log('Nothing was asked for: the event is as it was.');
            } elseif ($changed === []) {
                \WP_CLI::success('The event is as asked already: nothing was changed.');
            } else {
                \WP_CLI::success('Changed of the event ' . FolderSync::printable((string) $row->folder) . ': ' . implode(', ', array_map([self::class, 'word'], $changed)) . '.');
            }
        }
    }

    /**
     * Shows one event: what "wp eventgallery events" lists of it, and its text.
     *
     * The name and the text are printed as a page in the language of the site shows them, or
     * a page in the language --language names: a language without a text of its own shows
     * the one of another language. "names" and "texts" list the languages which have one of
     * their own. The password itself is never printed.
     *
     * ## OPTIONS
     *
     * <folder>
     * : The folder name of the event, as "wp eventgallery events" lists it.
     *
     * [--language=<tag>]
     * : The language to print the name and the text in, for example de-DE.
     *
     * [--field=<field>]
     * : Print the value of one field and nothing else.
     *
     * [--fields=<fields>]
     * : Print only these fields, separated by commas.
     *
     * [--format=<format>]
     * : How to print the event.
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
     *     wp eventgallery event get wedding-2026
     *     wp eventgallery event get wedding-2026 --field=text --language=de-DE
     *     wp eventgallery event get wedding-2026 --format=json
     *
     * @param string[]             $args
     * @param array<string, mixed> $assoc
     */
    public function get(array $args, array $assoc): void
    {
        $row = self::event((string) ($args[0] ?? ''));
        $tag = self::language($assoc);

        $item = self::printed($row, $tag);
        $item['language'] = $tag;
        $item['text'] = (string) (new Localizablestring(isset($row->text) ? (string) $row->text : null))->get($tag);
        $item['names'] = self::languages(isset($row->description) ? (string) $row->description : null);
        $item['texts'] = self::languages(isset($row->text) ? (string) $row->text : null);

        $formatter = new \WP_CLI\Formatter($assoc, array_keys($item));
        $formatter->display_item($item);
    }

    /**
     * The row of the event the command names, or the end of the command: an event which is
     * not there, and an event this plugin cannot read.
     */
    private static function event(string $folder): object
    {
        $other = null;
        $row = EventUpdate::row($folder, $other);
        if ($row === null) {
            \WP_CLI::error('There is no event ' . FolderSync::printable($folder) . '.'
                . ($other !== null ? ' There is an event ' . FolderSync::printable($other) . ': the name of an event is written as it is listed.' : '')
                . ' "wp eventgallery events" lists the events.');
        }

        try {
            FolderFactory::getInstance()->getFolder((string) $row->folder);
        } catch (\Error $error) {
            // the class of an event which lies on Flickr or on a shared page is not in
            // the plugin yet; any other error is one
            if (Plugin::notInThePlugin($error) === null) {
                throw $error;
            }
            $type = FolderTypeFactory::getInstance()->getFolderTypeById((int) $row->foldertypeid);
            \WP_CLI::error('The event ' . FolderSync::printable($folder) . ' is left alone: this plugin cannot read events of the type ' . $type->getName() . '.');
        }

        return $row;
    }

    /**
     * The language a name and a text are stored for and printed in: the one --language names,
     * else the language of the site.
     *
     * @param array<string, mixed> $assoc
     */
    private static function language(array $assoc): string
    {
        if (!\array_key_exists('language', $assoc)) {
            return Container::translator()->defaultTag();
        }

        $tag = EventUpdate::language(self::typed($assoc, 'language'));
        if ($tag === null) {
            \WP_CLI::error('--language=' . FolderSync::printable(self::typed($assoc, 'language')) . ' is no language. Write it as de-DE or de_DE.');
        }

        return $tag;
    }

    /**
     * The value of an option which takes one. `--no-name` and `--no-text` are an empty value:
     * the name or the text of the language is taken away.
     *
     * @param array<string, mixed> $assoc
     */
    private static function typed(array $assoc, string $option): string
    {
        $value = $assoc[$option] ?? '';
        if ($value === true) {
            \WP_CLI::error('--' . $option . ' needs a value.');
        }

        return $value === false ? '' : (string) $value;
    }

    /**
     * The text of a file, or of the standard input for "-".
     */
    private static function fromFile(string $file): string
    {
        if ($file === '-') {
            $text = \defined('STDIN') ? stream_get_contents(\STDIN) : false;
            if ($text === false) {
                \WP_CLI::error('The text could not be read from the standard input.');
            }

            return (string) $text;
        }

        if ($file === '' || !is_file($file) || !is_readable($file)) {
            \WP_CLI::error('--text-file: there is no file ' . FolderSync::printable($file) . ' which can be read.');
        }
        if ((int) filesize($file) > EventUpdate::LONGEST_TEXT) {
            \WP_CLI::error('--text-file: the file is larger than the text of an event can be (' . EventUpdate::LONGEST_TEXT . ' bytes).');
        }
        $text = file_get_contents($file);
        if ($text === false) {
            \WP_CLI::error('--text-file: the file ' . FolderSync::printable($file) . ' could not be read.');
        }

        return (string) $text;
    }

    /**
     * The groups as the row takes them, or the end of the command for what is no group.
     *
     * @param string[] $notes sentences for the site owner; this adds to them
     */
    private static function groups(string $typed, array &$notes): string
    {
        $groups = EventUpdate::groups($typed);
        $known = 'The roles of this site: ' . implode(', ', array_map([FolderSync::class, 'printable'], array_map('strval', array_keys(wp_roles()->roles))))
            . '. "registered" is everybody who is signed in, "everybody" every visitor.';

        if ($groups['unknown'] !== []) {
            $names = array_map([FolderSync::class, 'printable'], $groups['unknown']);
            $numbers = array_filter($groups['unknown'], static fn (string $name): bool => ctype_digit($name)) !== [];
            \WP_CLI::error('--groups: ' . implode(', ', $names) . (\count($names) === 1 ? ' is no role' : ' are no roles') . ' of this site. '
                . ($numbers ? 'A number is the id of a user group of Joomla; WordPress has roles. ' : '') . $known);
        }
        if ($groups['shadowed'] !== []) {
            \WP_CLI::error('--groups: an event cannot be limited to the role ' . implode(', ', array_map([FolderSync::class, 'printable'], $groups['shadowed']))
                . ': Event Gallery reads that name as 1, which is everybody. Give the role another name.');
        }
        if ($groups['stored'] === '') {
            \WP_CLI::error('--groups names no group. To take the groups of the event away: --no-groups. ' . $known);
        }

        foreach ($groups['notes'] as $note) {
            $notes[] = $note;
        }

        return $groups['stored'];
    }

    /**
     * Whether a row says that every visitor sees the event on a page: published, no password,
     * and no groups but everybody. The publishing window and the default of the options are not
     * asked - this decides about a hint, not about access.
     */
    private static function isOpen(object $row): bool
    {
        if ((int) ($row->published ?? 0) !== 1 || (string) ($row->password ?? '') !== '') {
            return false;
        }
        $groups = array_filter(explode(',', (string) ($row->usergroupids ?? '')));

        return $groups === [] || \in_array(WordPressGroups::EVERYBODY, $groups);
    }

    /**
     * An event as it is printed: as `wp eventgallery events` reads it - the way a gallery
     * does -, with what this command sets.
     *
     * @return array<string, int|string>
     */
    private static function printed(object $row, string $tag): array
    {
        $event = FolderFactory::getInstance()->getFolder((string) $row->folder);
        if (!$event instanceof Folder) {
            \WP_CLI::error('The event ' . FolderSync::printable((string) $row->folder) . ' could not be read.');
        }
        $shown = ImageAccess::getInstance()->canShowInArticle($event);
        $name = (string) (new Localizablestring(isset($row->description) ? (string) $row->description : null))->get($tag);

        return [
            'event' => FolderSync::printable((string) $event->getFolderName()),
            'name' => FolderSync::printable(wp_strip_all_tags($name)),
            'type' => FolderTypeFactory::getInstance()->getFolderTypeById((int) $row->foldertypeid)->getName(),
            'images' => (int) $event->getFileCount(),
            'published' => $event->isPublished() ? 'yes' : 'no',
            'shown' => $shown->allowed ? 'yes' : (string) $shown->reason?->value,
            'password' => $event->hasPassword() ? 'yes' : 'no',
            'groups' => FolderSync::printable(EventUpdate::groupsAsWords(isset($row->usergroupids) ? (string) $row->usergroupids : null)),
            'date' => (string) ($row->date ?? '') === '' ? '-' : substr((string) $row->date, 0, 10),
        ];
    }

    /**
     * The languages which have a text of their own in a stored value, for a person.
     */
    private static function languages(?string $stored): string
    {
        $tags = (new Localizablestring($stored))->tags();

        return $tags === [] ? ((string) $stored === '' ? '-' : 'every language') : implode(', ', array_map([FolderSync::class, 'printable'], $tags));
    }

    /** A column of the row as the command names it. */
    private static function word(string $column): string
    {
        return ['description' => 'name', 'usergroupids' => 'groups', 'published' => 'publishing', 'date' => 'day'][$column] ?? $column;
    }
}
