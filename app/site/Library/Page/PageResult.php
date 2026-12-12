<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

defined('ABSPATH') || exit;

/**
 * What a page assembler answers: what the shell of a platform has to do with the request.
 *
 * A page assembler (EventsPage and its neighbours) is the data preparation of a page as a
 * class which names no platform. It reads the request (Port\ApplicationInterface) and the
 * placement it is handed (Placement), asks the Library for the data, and returns one of four
 * answers. It sends nothing itself: no redirect, no status, no title - so the same answer can
 * be applied by a view of Joomla in the middle of the request (AppliesPageResult) and by the
 * plugin for WordPress before the theme prints the head, and a test reads it as a value.
 *
 * | Answer   | Meaning                                                                    | Status |
 * |----------|----------------------------------------------------------------------------|--------|
 * | Render   | print this layout with these properties; tell the document this (Head)      | 200    |
 * | Refused  | a Render the visitor gets instead of the page he may not see                | 403    |
 * | Redirect | send the visitor to this internal address, or to this URL of the platform   | 303    |
 * | NotFound | there is no such page; the platform shows its own with this sentence        | 404    |
 *
 * decisions/page-assemblers.md; architecture/platform-abstraction.md, "The page
 * assemblers".
 */
abstract class PageResult
{
    /** @return int the status of the answer */
    abstract public function status(): int;
}
