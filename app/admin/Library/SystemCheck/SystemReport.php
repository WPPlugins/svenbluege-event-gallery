<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\SystemCheck;

defined('ABSPATH') || exit;

/**
 * What the system check shows, as each platform fills it: the one template systemcheck/default
 * prints it on Joomla and in the WordPress plugin. Texts are translated by the platform which
 * fills the report; a part a platform does not have stays empty and the template leaves its card
 * out - Joomla has the database checks and the installed parts, the plugin the rows of its checks.
 * See documentation_internal/concepts/system-check.md.
 */
final class SystemReport
{
    /** @var string[] what needs the attention of the site owner, in sentences */
    public array $problems = [];

    /** The sentence below "Everything is fine". */
    public string $fineDetail = '';

    /**
     * The tiles below the verdict, each: id, label, value, and either detail (one line of text)
     * or status (['class' => the classes of the badge, 'text' => its word]) with a note; apart is
     * true for a note which says something else than the status (it stands in a block of its own).
     *
     * @var array<int, array{id: string, label: string, value: string, detail?: string, status?: array{class: string, text: string}, note?: string, apart?: bool}>
     */
    public array $tiles = [];

    /**
     * The database checks, null on a platform without them: schemaVersion (null: none recorded),
     * target (the version of the newest update file), counts (by ok, error, skipped, unchecked),
     * rows (each with status, file, message) and link (where the platform repairs them).
     *
     * @var array{schemaVersion: ?string, target: string, counts: array<string, int>, rows: object[], link: string}|null
     */
    public ?array $database = null;

    /**
     * The installed parts of Event Gallery, each with name, element, type, folder, version and
     * enabled; none on a platform which is one plugin.
     *
     * @var object[]
     */
    public array $parts = [];

    /** How many parts are shown at once; the others open below. */
    public int $partsOpen = 6;

    /**
     * The checks of a platform which states each requirement in a row, each: id, label, value
     * (what it found) and ok.
     *
     * @var array<int, array{id: string, label: string, value: string, ok: bool}>
     */
    public array $rows = [];

    /** The options as "name: value" lines, secrets hidden (SupportText::optionLines()). */
    public string $optionsText = '';

    /** The versions as lines of text. */
    public string $versionsText = '';

    /** @var array<string, string[]> the last entries of every log, newest first, by its name */
    public array $logs = [];

    /** How many entries of a log the page shows at most. */
    public int $logLines = 0;

    /** Everything as plain text for a support request (SupportText::of()). */
    public string $supportText = '';
}
