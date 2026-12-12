<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Events;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderRecord;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressGroups;

defined('ABSPATH') || exit;

/**
 * What a site owner says about an event - its name, its text, its password, the groups which
 * see it, its day, whether it is published - as the row of the event takes it.
 *
 * The rules of what is stored, for everything which sets them on WordPress: the command
 * `wp eventgallery event update` today (Cli\EventCommand), the screen of an event later. The
 * row itself is written by the records port (Platform\WordPressRecords) with the rules of an
 * event (Folder\FolderRecord of the application), as the sync writes it: its `modified`
 * moves, nothing else does - not its position, not its images, not its thumbnails.
 *
 * The rules (documentation_internal/decisions/wordpress-plugin-build.md):
 *
 *  - A text is stored as WordPress stores the content of a post somebody without the right to
 *    write any markup sends: through wp_kses_post(). What a page shows is filtered again where
 *    it is printed (Platform\WordPressTextFilter::prepared()); the stored text is safe for a
 *    reader which forgets to.
 *  - A name is one line of words: its tags are taken out (the text filter port,
 *    withoutTags()), and nothing is written as an entity - a name also stands where no markup
 *    is read, in the alt text of an image and in the title of a page, and `&amp;` would be
 *    shown there letter by letter.
 *  - A name and a text have languages (Database\Localizablestring): the text of one language is
 *    replaced, the others stay.
 *  - The groups are stored as the comparison reads them, which forgives nothing
 *    (Common\UserGroups): the names of roles of this site, the key of everybody and the key of
 *    everybody who is signed in, separated by commas, without a blank. What is no role of the
 *    site is refused, and so is a role an event cannot be limited to.
 *  - A password is stored as it stands, as on Joomla. What nobody could type into the
 *    password form is refused.
 */
final class EventUpdate
{
    /** The word a site owner may write for the key of everybody (WordPressGroups::EVERYBODY). */
    public const EVERYBODY_WORD = 'everybody';

    /** The column of a password holds 250 characters. */
    public const LONGEST_PASSWORD = 250;

    /** The columns of a name and a text hold 65,535 bytes (TEXT), with the JSON around them. */
    public const LONGEST_TEXT = 65535;

    /**
     * The row of an event by its folder name, letter by letter - the table tells no capitals
     * apart, and "Wedding" is not the event "wedding".
     *
     * @return object|null the row; null when there is no such event. `$other` is the name of
     *                     the event the table found for another spelling, if it found one.
     */
    public static function row(string $folder, ?string &$other = null): ?object
    {
        $other = null;
        if ($folder === '') {
            return null;
        }

        $database = self::database();
        $query = $database->getQuery(true)
            ->select('*')
            ->from($database->quoteName(FolderRecord::TABLE))
            ->where($database->quoteName('folder') . ' = :folder')
            ->bind(':folder', $folder);
        $row = $database->setQuery($query)->loadObject();

        if (!\is_object($row)) {
            return null;
        }
        if ((string) $row->folder !== $folder) {
            $other = (string) $row->folder;

            return null;
        }

        return $row;
    }

    /**
     * A name as it is stored: its words without tags, on one line. No entity is decoded or
     * written: "Anna & Ben" and "a < b" stay as they are written.
     *
     * @return string|null null for a name which is no text (no UTF-8)
     */
    public static function name(string $typed): ?string
    {
        if (!self::isText($typed)) {
            return null;
        }

        return self::oneLine(Container::textFilter()->withoutTags($typed));
    }

    /**
     * A text as it is stored: without what WordPress takes out of the content of a post, its
     * lines ending as Unix ends them, and without the white space around it.
     *
     * @return string|null null for a text which is no text (no UTF-8)
     */
    public static function text(string $typed): ?string
    {
        if (!self::isText($typed)) {
            return null;
        }

        return trim((string) wp_kses_post(self::lines($typed)));
    }

    /**
     * Whether the filter took something out of what was typed. The white space around it, the
     * ends of its lines and a character which is written as an entity now (`&` as `&amp;` in a
     * text) are no such change.
     */
    public static function filtered(string $typed, string $stored, bool $oneLine): bool
    {
        $typed = $oneLine ? self::oneLine($typed) : trim(self::lines($typed));
        $plain = static fn (string $text): string => html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return $plain($typed) !== $plain($stored);
    }

    /**
     * The stored value of a name or a text after the text of one language was replaced.
     *
     * @param string|null $stored what the row holds
     * @param string      $tag    the language tag (self::language())
     * @param string      $text   the text of that language; empty takes its entry away
     *
     * @return string|null the value for the row; null when it does not fit the column
     */
    public static function localized(?string $stored, string $tag, string $text): ?string
    {
        $texts = new Localizablestring($stored);
        $texts->replace($tag, $text);
        $value = $texts->stored();

        return \strlen($value) > self::LONGEST_TEXT ? null : $value;
    }

    /**
     * A language tag as the texts of an event are stored under it: `de-DE`, also for the
     * locale `de_DE` and for `de_DE_formal`, as the translator names the language of a request
     * (Platform\WordPressTranslator::tag()).
     *
     * @return string|null null for what is no language tag
     */
    public static function language(string $typed): ?string
    {
        $parts = explode('-', str_replace('_', '-', trim($typed)));
        $tag = isset($parts[1]) ? $parts[0] . '-' . $parts[1] : $parts[0];

        return preg_match('/^[a-z]{2,3}(-[A-Za-z0-9]{2,8})?$/', $tag) === 1 ? $tag : null;
    }

    /**
     * The languages this site can speak, as tags: the language of the site and the installed
     * ones.
     *
     * @return string[]
     */
    public static function languagesOfTheSite(): array
    {
        $tags = [];
        foreach (array_merge([get_locale(), 'en_US'], (array) get_available_languages()) as $locale) {
            $tag = self::language((string) $locale);
            if ($tag !== null) {
                $tags[$tag] = $tag;
            }
        }

        return array_values($tags);
    }

    /**
     * The groups of an event as its row takes them (`usergroupids`), from what a site owner
     * wrote: names separated by commas, blanks around a name allowed.
     *
     *  - `1`, or the word `everybody` where no role has that name: the key of everybody;
     *  - `registered`: the key of everybody who is signed in;
     *  - the name of a role of the site, letter by letter.
     *
     * Everything else is no group and is refused - a name with a capital, an id of a user group
     * of Joomla, a role of another site -, and so is a role whose name the application reads as
     * everybody (WordPressGroups::shadowedRoles()): the event would be open to all.
     *
     * @return array{stored: string, groups: string[], unknown: string[], shadowed: string[], notes: string[]}
     *         `stored` is the value of the row and only to be stored when `unknown` and
     *         `shadowed` are empty; `notes` are sentences for the site owner
     */
    public static function groups(string $typed): array
    {
        $roles = wp_roles();
        $shadowedRoles = WordPressGroups::shadowedRoles();
        $groups = [];
        $unknown = [];
        $shadowed = [];
        $notes = [];

        foreach (explode(',', $typed) as $name) {
            $name = trim($name);
            if ($name === '') {
                continue;
            }

            if ($name === WordPressGroups::EVERYBODY) {
                $groups[WordPressGroups::EVERYBODY] = WordPressGroups::EVERYBODY;
                if ($roles->is_role($name)) {
                    $notes[] = 'This site has a role named "1". Event Gallery reads 1 as everybody: the event is open to all visitors, not only to that role.';
                }
            } elseif ($name === WordPressGroups::REGISTERED) {
                $groups[WordPressGroups::REGISTERED] = WordPressGroups::REGISTERED;
                if ($roles->is_role($name)) {
                    $notes[] = 'This site has a role named "registered". Event Gallery reads registered as everybody who is signed in: the event is open to all of them, not only to that role.';
                }
            } elseif ($roles->is_role($name)) {
                if (isset($shadowedRoles[$name])) {
                    $shadowed[] = $name;
                } else {
                    $groups[$name] = $name;
                }
            } elseif ($name === self::EVERYBODY_WORD) {
                $groups[WordPressGroups::EVERYBODY] = WordPressGroups::EVERYBODY;
            } else {
                $unknown[] = $name;
            }
        }

        $groups = array_values(array_map('strval', $groups));
        if (\count($groups) > 1 && \in_array(WordPressGroups::EVERYBODY, $groups, true)) {
            $notes[] = 'Everybody is among the groups: the event is limited to nobody.';
        } elseif (\count($groups) > 1 && \in_array(WordPressGroups::REGISTERED, $groups, true)) {
            $notes[] = 'Everybody who is signed in is among the groups: the roles beside it limit nothing.';
        }

        return ['stored' => implode(',', $groups), 'groups' => $groups, 'unknown' => $unknown, 'shadowed' => $shadowed, 'notes' => $notes];
    }

    /**
     * The groups of a row as a person reads them: the names as they are stored, `everybody`
     * for the key of everybody, and `-` for an event which names none (the default of the
     * options decides then).
     */
    public static function groupsAsWords(?string $stored): string
    {
        $names = array_filter(explode(',', (string) $stored), static fn (string $name): bool => $name !== '');
        if ($names === []) {
            return '-';
        }

        return implode(',', array_map(static fn (string $name): string => $name === WordPressGroups::EVERYBODY ? self::EVERYBODY_WORD : $name, $names));
    }

    /**
     * Why a password cannot be stored, or null when it can. A password is stored as it stands -
     * `0` is one, blanks are one -, so what is refused is what the password form could never
     * send or the column could not hold: the event would be locked for good.
     */
    public static function passwordProblem(string $password): ?string
    {
        if ($password === '') {
            return 'it is empty';
        }
        if (!self::isText($password)) {
            return 'it is no text (UTF-8)';
        }
        if (preg_match('/[\p{Cc}\p{Zl}\p{Zp}]/u', $password) === 1) {
            return 'it holds a line break or a control character, which nobody can type into the password form';
        }
        if (mb_strlen($password, 'UTF-8') > self::LONGEST_PASSWORD) {
            return 'it is longer than ' . self::LONGEST_PASSWORD . ' characters';
        }

        return null;
    }

    /**
     * The day of an event as its row takes it.
     *
     * @return string|null `Y-m-d 00:00:00`; null for what is no day written as 2026-06-06
     */
    public static function date(string $typed): ?string
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $typed, new \DateTimeZone('UTC'));
        if ($day === false || $day->format('Y-m-d') !== $typed || (int) $day->format('Y') < 1000) {
            return null;
        }

        return $day->format('Y-m-d') . ' 00:00:00';
    }

    /**
     * Stores what changed of an event, through the records port: the row of the id with the
     * columns named, by the rules of an event. Columns which hold what they held are left out,
     * and a row nothing changed of is not written - its `modified` stays.
     *
     * @param object               $row     the row as it is (self::row())
     * @param array<string, mixed> $columns description, text, password, usergroupids, date,
     *                                      published - those which were asked for
     *
     * @return string[] the columns which were written; empty when nothing changed
     */
    public static function store(object $row, array $columns): array
    {
        $changed = [];
        foreach ($columns as $column => $value) {
            // compared as texts: "no password" and "no day" are NULL or the empty text, one answer
            if ((string) $value !== (string) ($row->$column ?? '')) {
                $changed[$column] = $value;
            }
        }
        if ($changed === []) {
            return [];
        }

        $stored = Container::records()->save('Folder', [FolderRecord::KEY => (int) $row->{FolderRecord::KEY}] + $changed);
        if ($stored === false) {
            throw new \RuntimeException('The row of the event was not stored.');
        }

        return array_keys($changed);
    }

    /** Whether a typed value is a text: UTF-8. */
    private static function isText(string $typed): bool
    {
        return $typed === '' || wp_check_invalid_utf8($typed) !== '';
    }

    /** A text on one line: a line break, a tab and a control character are a blank. */
    private static function oneLine(string $text): string
    {
        return trim((string) preg_replace('/[\s\p{Cc}\p{Zl}\p{Zp}]+/u', ' ', $text));
    }

    private static function lines(string $text): string
    {
        return str_replace(["\r\n", "\r"], "\n", $text);
    }

    private static function database(): DatabaseInterface
    {
        return Container::get(DatabaseInterface::class);
    }
}
