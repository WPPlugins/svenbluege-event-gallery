<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Common;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;
use Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface;

defined('ABSPATH') || exit;

/**
 * What a template of the backend may ask of the view which renders it, besides the view context
 * of every template: the controls the platform makes for a list and a form, and the toolbar.
 *
 * A screen of the backend prints controls which are the platform's - the check boxes of a list
 * and their "check all", the state toggle of a row, the fields of a form - and which the scripts
 * of the platform drive. A template the plugin shares cannot print them as values
 * (concepts/output-contract.md, "Markup of the platform"): it asks the view, and the platform
 * prints its own control where the call stands. On Joomla that is what the templates called until
 * then (Common\View: HTMLHelper and the Form of Joomla), byte for byte; the WordPress plugin
 * prints its controls with the same classes and hooks. The toolbar is a definition the view hands
 * over (setToolbar()). The tools of a list - the search tools, a sorting heading, the footer with
 * the pages - are the platform's as well. See
 * documentation_internal/architecture/platform-abstraction.md, "The view context".
 */
interface BackendViewContextInterface extends ViewContextInterface
{
    /**
     * The areas of the backend a platform may not have yet, the words offers() takes in the
     * backend besides the controls of every template: a screen by the name of its view (the form
     * of a method, which its list links, the page of an order, which the order list links, and the
     * form of an email template, which its list and the overview of the mails link, as well), the
     * options of the component, its categories, the help and news of the overview (the manual of
     * the component), and what the overview offers beside its links - the articles with the
     * content plugin, the guided tour of a new event, the offer of Event Gallery Extended, and the
     * clean-up of old files and carts, and the users of the platform's own user manager, which the
     * order page names (`users`: "Joomla! User", else "Account"). Joomla has every area; the WordPress plugin gets them
     * screen by screen. See documentation_internal/concepts/backend-overview.md, "The groups".
     */
    public const AREAS = [
        'events', 'files', 'orders', 'order', 'salesstatistics', 'downloadlog', 'messages',
        'options', 'design', 'categories', 's3accounts', 'googlephotosaccounts', 'flickraccounts', 'watermarks',
        'sync', 'thumbnailgenerator', 'cache', 'systemcheck', 'gdpr', 'transfer',
        'imagetypes', 'imagetypegroups', 'imagetypesets', 'orderstatuses', 'surcharges', 'promotions',
        'shippingmethods', 'paymentmethods', 'emailtemplates', 'paymentmethod', 'shippingmethod', 'surcharge', 'emailtemplate',
        'help', 'articles', 'guided tour', 'extended offer', 'cleanup', 'users',
    ];

    /**
     * Prints the check box in the head of a list which checks every row.
     */
    public function showCheckAll(): void;

    /**
     * Prints the check box of a row of a list (cb<i>, posting the id among the checked rows).
     *
     * @param int        $i    the row, counted from 0
     * @param int|string $id   the record of the row
     * @param string     $name what the row is, for the label of the box
     */
    public function showCheckbox(int $i, int|string $id, string $name): void;

    /**
     * Prints the state of a row: a toggle which posts <prefix>publish or <prefix>unpublish of the
     * row, named after the item ("Unpublish Logo"); for a user who may not change the state the
     * state alone, titled Published or Unpublished. A record with a publishing window (an event)
     * hands it over: a published record which is pending or expired shows the icon of that state,
     * and the title names the state and the start and the finish of the window.
     *
     * @param bool   $published  the state of the record
     * @param int    $i          the row, counted from 0
     * @param string $taskPrefix the controller of the list with its dot, e.g. watermarks.
     * @param bool   $canChange  the user may change the state
     * @param string $name       what the row is
     * @param array{state?: string, start?: string, finish?: string} $window the state of the window
     *        (published, pending, expired, unpublished; Event\EventListData::window()) and its start
     *        and finish as words, '' for none; empty for a record without a window
     */
    public function showPublished(bool $published, int $i, string $taskPrefix, bool $canChange, string $name, array $window = []): void;

    /**
     * Prints a button which posts a task of the screen with the form of the screen: the Process
     * button of the batch dialog of the event list. Joomla prints its toolbar button element,
     * which submits the form of the list like a button of the toolbar.
     *
     * @param string $task  the task, e.g. event.batch
     * @param string $label the language key of the button
     * @param string $class a class of the place of the button, e.g. ms-auto
     */
    public function showTaskButton(string $task, string $label, string $class = ''): void;

    /**
     * The address a script of the screen asks a tool of the backend at, as the platform answers
     * the tool: Joomla the task of its AJAX controller with the form token in the address,
     * WordPress the route of the REST API, whose nonce the wrapper of the screen names or, for a
     * tool whose script sends no header (the connection check of an S3 account), the address
     * carries. The address is plain (not escaped for an attribute).
     *
     * @param string $tool   the tool, e.g. thumbnails
     * @param string $action its action, e.g. missing (the counter of the missing thumbnails)
     * @param array<string, int|string> $words the words of the address the tool reads, e.g.
     *        ['accountid' => 5] for the connection check of an S3 account
     * @throws \InvalidArgumentException for a tool the platform does not answer
     */
    public function toolAddress(string $tool, string $action, array $words = []): string;

    /**
     * Prints the fields of a fieldset of a form - label, control, hint, as the form of the
     * platform renders a field. Anything which is no form of the platform is refused.
     *
     * @param object $form a form of the platform
     * @param string $name the fieldset
     */
    public function showFieldset(object $form, string $name): void;

    /**
     * Prints one field of a form as showFieldset() prints each of its fields.
     *
     * @param object $form    a form of the platform
     * @param string $name    the field
     * @param array{class?: string} $options what the form of the platform takes for a field: the
     *        class of its control group (the Position of the inline editor of the image list is
     *        hidden below md by its classes)
     */
    public function showField(object $form, string $name, array $options = []): void;

    /**
     * Prints a set of tabs below the cards of a form: a tab per entry, whose content is a snippet
     * of the template. Joomla prints its tabs (uitab: the chosen tab remembered, an accordion below
     * 768 px); the WordPress plugin a tab list with its panels, which its host script switches and
     * remembers. See documentation_internal/concepts/backend-design.md, "Tabs below the cards".
     *
     * @param string $set    the id of the set, e.g. eventTabs: what the platform remembers the
     *                       chosen tab by
     * @param array<string, array{label: string, snippet: string, values?: array}> $tabs by the
     *                       id of each tab: the language key of its label, the snippet of its
     *                       content and the values of the snippet
     * @param string $active the tab shown first
     */
    public function showTabs(string $set, array $tabs, string $active): void;

    /**
     * Hands the toolbar of the screen to the platform, which shows it where its screens have
     * their toolbar.
     */
    public function setToolbar(Toolbar $toolbar): void;

    /**
     * Prints the search tools of the list of the screen where the call stands: the search, the
     * filters and the sort of its filter form, with the state of the list. Joomla prints its own
     * search tools (joomla.searchtools.default with the view); the WordPress plugin the snippet
     * list/searchtools.
     */
    public function showSearchTools(): void;

    /**
     * Prints the heading of a column which sorts the list: a link which sorts by the column - the
     * current column in the other direction, another column in its first direction - with the
     * icon of the direction of the current one.
     *
     * @param string $label  the language key of the heading
     * @param string $column the column, as the definition of the list names it (f.date)
     * @param string $first  the direction a click sorts the column in while it is not the
     *                       current one: ASC, or DESC for a column whose highest value comes
     *                       first (the date and the revenue of the sales statistics)
     */
    public function showSortHeading(string $label, string $column, string $first = 'ASC'): void;

    /**
     * Prints the footer of the list: where the page stands and the links to the other pages,
     * which keep the search, the filters and the sort. Joomla prints the footer of its
     * pagination; the WordPress plugin the snippet list/pagination.
     */
    public function showListFooter(): void;
}
