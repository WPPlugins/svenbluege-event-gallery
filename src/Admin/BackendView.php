<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListPage;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListState;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;
use Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface;
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventListData;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Field;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Form;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\FieldMarkup;
use Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextTrait;
use Svenbluege\Eventgallery\WordPress\Frontend\Assets;
use Svenbluege\Eventgallery\WordPress\Rest\AdminRoutes;
use Svenbluege\Eventgallery\WordPress\Rest\FlickrRoutes;
use Svenbluege\Eventgallery\WordPress\Rest\S3AccountCheckRoute;
use Svenbluege\Eventgallery\WordPress\Rest\SalesStatisticsRoute;

defined('ABSPATH') || exit;

/**
 * $this of a template of the backend on WordPress: the view context of the application
 * (View\ViewContextTrait) with the controls of the backend (Common\BackendViewContextInterface),
 * printed by the plugin with the classes and the hooks the scripts of the backend drive
 * (architecture/wordpress-backend-view.md, "The view context"). On Joomla the base view of the backend
 * is this object (Administrator\Library\Common\View), which prints Joomla's controls.
 *
 * - **The snippets** come from app/tmpl/admin/snippets, then app/tmpl/site/snippets - the
 *   backend first, as the view of Joomla looks for them.
 * - **The controls** are the plugin's markup with Joomla's classes and hooks: the check box of a
 *   row `cb<i>` posting `cid[]`, "check all" (`data-eg-check-all`), the state toggle and the
 *   buttons of a row as `js-grid-item-action` with `data-item-id` and `data-item-task`, which the
 *   script of the plugin posts (media/platform/wordpress/WordPressBackendHost.js). Every value is
 *   escaped where it is printed, by hand, as the system check prints.
 * - **The form token** (`form/token`, behind `offers('formtoken')`) is the nonce of the screen,
 *   printed by the CSRF port: the snippet of the component prints its field through richText(),
 *   which is wp_kses_post() in the plugin and would drop the input.
 * - **The toolbar** is the definition the view hands over (setToolbar()), printed in the frame of
 *   the page with the title of the screen; its buttons carry their task (`data-eg-task`), the
 *   group *Actions* is a `details` element, and a button which needs a checked row or asks before
 *   a delete says so in a data attribute. A copy is the button of CopyText.js with the id and the
 *   data attributes Joomla's toolbar gives it, the help a link to the manual in a new window, the
 *   options a link to their screen for who may change them (Admin\OptionsScreen).
 * - **The wrapper** says what the script of the page needs of the platform: the sentence for a
 *   missing selection and the address of the upload folder, below which the picker of the Media
 *   Library takes the path of an image.
 * - **The tools of a list** come from the state of the list (listState, listPage) and its filter
 *   form (filterForm): the snippets list/searchtools and list/pagination of the component, and
 *   the sorting heading as a link. Every link is the address of the list with the words of the
 *   state (Backend\ListState::words()), so a page, a sort and a filter keep the others; nothing
 *   is kept in a session.
 */
#[\AllowDynamicProperties]
final class BackendView implements BackendViewContextInterface
{
    use ViewContextTrait {
        show as private showSnippet;
    }

    /** The templates of the backend below the folder of the plugin. */
    public const TEMPLATES = 'app/tmpl/admin';

    /** The class of the wrapper of every screen: the scope of the stylesheet of the backend. */
    public const WRAPPER = 'eventgallery-admin';

    /** The label key of each kind of button which names none, and its icon: Joomla's words. */
    private const BUTTONS = [
        'new' => ['JTOOLBAR_NEW', 'new', 'btn-success'],
        'edit' => ['JTOOLBAR_EDIT', 'edit', 'btn-secondary'],
        'publish' => ['JTOOLBAR_PUBLISH', 'publish', 'btn-secondary'],
        'unpublish' => ['JTOOLBAR_UNPUBLISH', 'unpublish', 'btn-secondary'],
        'delete' => ['JTOOLBAR_DELETE', 'delete', 'btn-danger'],
        'apply' => ['JTOOLBAR_APPLY', 'apply', 'btn-success'],
        'save' => ['JTOOLBAR_SAVE', 'save', 'btn-secondary'],
        'save2copy' => ['JTOOLBAR_SAVE_AS_COPY', 'save-copy', 'btn-secondary'],
        'cancel' => ['JTOOLBAR_CANCEL', 'cancel', 'btn-danger'],
        'link' => ['', '', 'btn-secondary'],
        'standard' => ['', '', 'btn-secondary'],
        'batch' => ['JTOOLBAR_BATCH', 'batch', 'btn-secondary'],
    ];

    /** @var bool the user may change the state of the rows (Common\View::$canChange on Joomla) */
    public $canChange = false;

    /** @var string[] the sentences of a refused save, shown above the form */
    public array $errors = [];

    /** The kinds of a notice of WordPress. */
    public const NOTICE_KINDS = ['success', 'warning', 'error', 'info'];

    /**
     * @var array<int, array{0: string, 1: string}> the notices of a task which answers its POST
     *      with the list (Admin\ListTasks::answer()): the kind of the notice of WordPress (one of
     *      NOTICE_KINDS) and the sentence, shown above the list beside the errors
     */
    public array $notices = [];

    /**
     * @var string the words of the button of a password while the password is shown, which the
     *             wrapper names for the host script; '' for a screen without a password
     */
    public string $hidePassword = '';

    /**
     * The fields of a filter form the search tools leave out, by group and name: the page size,
     * which is a Screen Option of the list (Admin\ListRequest). The category and the tag are
     * drawn by the form engine with the terms of the site (Setup\Taxonomies).
     */
    public const LEFT_OUT = ['list' => ['limit']];

    /** The number of pages the footer names around the current one. */
    private const PAGES_SHOWN = 10;

    /** @var ListState|null the state of the list of a list screen; null for a screen without a list */
    public ?ListState $listState = null;

    /** @var ListPage|null the page of the list the screen shows */
    public ?ListPage $listPage = null;

    /** @var Form|null the filter form of the list (forms/filter_<list>.xml), without a form control */
    public ?Form $filterForm = null;

    /**
     * @var string the internal address of the list with the words a screen adds (`&folderid=5`);
     *             '' for the screen itself, index.php?option=com_eventgallery&view=<screen>
     */
    public string $listAddress = '';

    private ?Toolbar $toolbar = null;

    /**
     * @param string $screen   the screen: its view, the word of its nonce and of data-eg-screen
     * @param string $template the template below TEMPLATES, without its ending: watermarks/default
     */
    public function __construct(public readonly string $screen, private readonly string $template)
    {
        if (!preg_match('~^[a-z][a-z0-9]*/[a-z_]+$~', $template)) {
            throw new \InvalidArgumentException('No template of the backend: ' . esc_html($template));
        }
    }

    /**
     * The controls and the areas of the backend the plugin has (BackendViewContextInterface::AREAS):
     * the form token, and the screens of the options, the watermarks, the system check, the
     * categories (the term screen of WordPress), the events and their images (the event form links
     * the image list, the image form the list of its event), the three tools - the sync, the
     * Thumbnail Creator and the cache. The page Design is a unit of the paid plugin
     * (Admin\DesignScreens): the free zip leaves the design editor out (decisions/wordpress-backend.md). No captcha, cart or
     * upload, and of the overview no articles, no guided tour and no help, but the offer of Extended
     * (Admin\ExtendedOffer; the free plugin shows it, the paid one not) and the two clean-ups of the statistics, as forms which post
     * their task (Admin\OverviewScreens); the formats of the shop (the list and the page of a
     * format), the format groups (the list and the page of a group) and the format sets (the list
     * and the page of a set), which the group Shop of the overview links, and the screens of the
     * formats, the event form, the event list and the header card of the image list link; the lists
     * of the payment methods, the shipping methods and the surcharges, which the group Shop links
     * and the shop hint of the event form, and the forms of a method (`paymentmethod`,
     * `shippingmethod`, `surcharge`), which the name of a row and New of a list link; the order
     * statuses (the list and the form of a status), which the group Shop links; the order list,
     * which the group Shop and the menu link, and the page of an order (`order`), which the number
     * of an order, "+ n more" and "Open the whole order" link; the page of the email templates,
     * which the group Shop links, and the form of a template (`emailtemplate`), which a template
     * of the page, its New and the Customise of a cell link; the promotion list, which the group
     * Shop and the menu link, and the form of a promotion (`promotion`), which its list links; the
     * image reports (`messages`) and the download log (`downloadlog`), which the group Main of the
     * overview, the menu and the page GDPR link; the sales statistics (`salesstatistics`), which the
     * group Main of the overview and the toolbar of the order list link. The upload screen needs no control of this list: its
     * script asks the routes of the upload. The overview shows the options to who may change them
     * (OverviewGroups asks it). The Events item has no link to a preview, as no page of the site
     * lists the events. The S3 accounts only where the plugin has their screens: the free zip
     * leaves them out, the paid plugin of slice 7 brings them (Admin\S3AccountScreens).
     */
    public const OFFERED = ['formtoken', 'extended offer', 'options', 'watermarks', 'systemcheck', 'categories', 'files', 'events', 'sync', 'thumbnailgenerator', 'cache', 'cleanup', 'imagetypes', 'imagetypegroups', 'imagetypesets', 'orders', 'order', 'orderstatuses', 'paymentmethods', 'paymentmethod', 'shippingmethods', 'shippingmethod', 'surcharges', 'surcharge', 'emailtemplates', 'emailtemplate', 'promotions', 'promotion', 'messages', 'downloadlog', 'salesstatistics', 'gdpr'];

    public function offers(string $control): bool
    {
        return \in_array($control, self::OFFERED, true)
            || ($control === 's3accounts' && class_exists(S3AccountScreens::class))
            || ($control === 'flickraccounts' && class_exists(FlickrAccountScreens::class))
            || ($control === 'design' && class_exists(DesignScreens::class));
    }

    /** Shows a snippet - the form token as the nonce field of the screen. */
    public function show(string $name, array $values = []): void
    {
        if ($name === 'form/token') {
            echo wp_kses(Container::csrf()->hiddenField(), ['input' => ['type' => true, 'id' => true, 'name' => true, 'value' => true]]);

            return;
        }

        $this->showSnippet($name, $values);
    }

    public function showCheckAll(): void
    {
        $label = $this->t('JGLOBAL_CHECK_ALL');
        ?><input class="form-check-input" autocomplete="off" type="checkbox" name="checkall-toggle" value="" title="<?php echo esc_attr($label); ?>" aria-label="<?php echo esc_attr($label); ?>" data-eg-check-all><?php
    }

    public function showCheckbox(int $i, int|string $id, string $name): void
    {
        ?><label for="cb<?php echo esc_attr((string) $i); ?>"><span class="visually-hidden"><?php echo esc_html($this->t('JSELECT') . ' ' . $name); ?></span></label><input class="form-check-input js-grid-item-is-checked" autocomplete="off" type="checkbox" id="cb<?php echo esc_attr((string) $i); ?>" name="cid[]" value="<?php echo esc_attr((string) $id); ?>"><?php
    }

    /**
     * The state of a row as a button of the list, or the state alone. A published row with a
     * window (an event) shows the icon of its state - pending, expired - and names the state and
     * the start and the finish of the window on lines of their own, in its title and for a screen
     * reader: the words of Joomla's tooltip.
     */
    public function showPublished(bool $published, int $i, string $taskPrefix, bool $canChange, string $name, array $window = []): void
    {
        $state = (string) ($window['state'] ?? 'published');
        $icon = 'icon-' . ($published ? (EventListData::STATE_ICONS[$state] ?? 'publish') : 'unpublish');
        $tips = [];
        if ((string) ($window['start'] ?? '') !== '') {
            $tips[] = $this->t('JLIB_HTML_PUBLISHED_START', (string) $window['start']);
        }
        if ((string) ($window['finish'] ?? '') !== '') {
            $tips[] = $this->t('JLIB_HTML_PUBLISHED_FINISHED', (string) $window['finish']);
        }
        $note = [];
        if ($published && $state === EventListData::STATE_PENDING) {
            $note[] = $this->t('JLIB_HTML_PUBLISHED_PENDING_ITEM');
        } elseif ($published && $state === EventListData::STATE_EXPIRED) {
            $note[] = $this->t('JLIB_HTML_PUBLISHED_EXPIRED_ITEM');
        }

        if (!$canChange) {
            $lines = implode("\n", array_merge([$this->t($published ? 'JPUBLISHED' : 'JUNPUBLISHED')], $note, $tips));
            ?><span class="tbody-icon jgrid" title="<?php echo esc_attr($lines); ?>"><span class="<?php echo esc_attr($icon); ?>" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($lines); ?></span></span><?php

            return;
        }

        $lines = implode("\n", array_merge([$this->t($published ? 'COM_EVENTGALLERY_LIST_UNPUBLISH_ITEM' : 'COM_EVENTGALLERY_LIST_PUBLISH_ITEM', $name)], $note, $tips));
        $task = $taskPrefix . ($published ? 'unpublish' : 'publish');
        ?><button type="button" class="<?php echo esc_attr('js-grid-item-action tbody-icon' . ($published ? ' active' : '')); ?>" data-item-id="cb<?php echo esc_attr((string) $i); ?>" data-item-task="<?php echo esc_attr($task); ?>" title="<?php echo esc_attr($lines); ?>"><span class="<?php echo esc_attr($icon); ?>" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($lines); ?></span></button><?php
    }

    /**
     * A button which posts the task with the form of the screen, as a button of the toolbar does
     * (`data-eg-task`, which the host script of the plugin answers): the Process button of the
     * batch dialog.
     */
    public function showTaskButton(string $task, string $label, string $class = ''): void
    {
        ?><button type="button" class="<?php echo esc_attr(trim('btn btn-success ' . $class)); ?>" data-eg-task="<?php echo esc_attr($task); ?>"><?php echo esc_html($this->t($label)); ?></button><?php
    }

    /**
     * The routes of the REST API the tools of the backend answer on (Rest\AdminRoutes); the nonce
     * of the REST API is named by the wrapper of the screen (`data-eg-token-header`,
     * `data-eg-token`). The connection check of an S3 account - where the plugin has it - carries
     * the nonce in its address (Rest\S3AccountCheckRoute): its scripts fetch the address and send no header. So does the
     * dialog "Sold images" of the sales statistics (Rest\SalesStatisticsRoute), whose address names
     * the period of the page as well.
     */
    public function toolAddress(string $tool, string $action, array $words = []): string
    {
        if ($tool === 's3accounts' && $action === 'check' && class_exists(S3AccountCheckRoute::class)) {
            return S3AccountCheckRoute::address((int) ($words['accountid'] ?? 0));
        }
        if ($tool === 'flickraccounts' && $action === 'check' && class_exists(FlickrRoutes::class)) {
            return FlickrRoutes::checkAddress((int) ($words['accountid'] ?? 0));
        }
        if ($tool === 'flickr' && $action === 'albums' && class_exists(FlickrRoutes::class)) {
            return FlickrRoutes::albumsAddress();
        }
        if ($tool === 'salesstatistics' && $action === 'files') {
            return SalesStatisticsRoute::address($words);
        }
        $routes = ['thumbnails' => ['missing' => 'thumbnails/missing']];
        if (!isset($routes[$tool][$action])) {
            throw new \InvalidArgumentException('The plugin answers no tool ' . esc_html($tool . '/' . $action) . ' of the backend.');
        }

        return AdminRoutes::address('/' . $routes[$tool][$action]);
    }

    /**
     * The control of a field of the engine where the call stands - the source of the event form,
     * a field of the search tools - through wp_kses() with what the engine writes for a rendered
     * field (Admin\FormMarkup), so a control of several parts (the segments and the fields of a
     * source) keeps them.
     */
    public function showControl(object $field, ?string $errorId = null): void
    {
        if (!$field instanceof Field) {
            throw new \InvalidArgumentException('A control is printed for a field of the form engine, not for ' . esc_html(\get_class($field)) . '.');
        }
        $control = (string) $field->input;
        echo wp_kses($errorId === null ? $control : FieldMarkup::withError($control, $errorId), FormMarkup::ALLOWED);
    }

    public function showFieldset(object $form, string $name): void
    {
        echo wp_kses(FormMarkup::formOfTheEngine($form)->renderFieldset($name), FormMarkup::ALLOWED);
    }

    public function showField(object $form, string $name, array $options = []): void
    {
        echo wp_kses(FormMarkup::formOfTheEngine($form)->renderField($name, null, null, $options), FormMarkup::ALLOWED);
    }

    /**
     * The tabs below the cards of a form: a tab list with a button per tab and a panel per tab,
     * whose content is the snippet of the tab. The host script switches them (click, the arrow keys,
     * Home and End) and remembers the chosen one per set (`data-eg-tabs`); without the script the
     * tab shown first stays open. The ids are those of the set and the tab.
     */
    public function showTabs(string $set, array $tabs, string $active): void
    {
        $id = static fn (string $tab): string => sanitize_html_class($set . '-' . $tab);
        ?><div class="eg-tabs" data-eg-tabs="<?php echo esc_attr($set); ?>"><div class="eg-tabs__list" role="tablist"><?php
        foreach ($tabs as $tab => $definition) :
            $current = (string) $tab === $active;
            ?><button type="button" class="eg-tabs__tab" role="tab" id="<?php echo esc_attr($id((string) $tab) . '-tab'); ?>" aria-controls="<?php echo esc_attr($id((string) $tab)); ?>" aria-selected="<?php echo esc_attr($current ? 'true' : 'false'); ?>" tabindex="<?php echo esc_attr($current ? '0' : '-1'); ?>" data-eg-tab="<?php echo esc_attr((string) $tab); ?>"><?php echo esc_html($this->t((string) $definition['label'])); ?></button><?php
        endforeach;
        ?></div><?php
        foreach ($tabs as $tab => $definition) :
            ?><div class="eg-tabs__panel" role="tabpanel" id="<?php echo esc_attr($id((string) $tab)); ?>" aria-labelledby="<?php echo esc_attr($id((string) $tab) . '-tab'); ?>" tabindex="0"<?php if ((string) $tab !== $active) : ?> hidden<?php endif; ?>><?php
            $this->show((string) $definition['snippet'], (array) ($definition['values'] ?? []));
            ?></div><?php
        endforeach;
        ?></div><?php
    }

    public function setToolbar(Toolbar $toolbar): void
    {
        $this->toolbar = $toolbar;
    }

    /**
     * The search tools of the list (snippet list/searchtools): the fields of the filter form,
     * bound with the state of the list, but those LEFT_OUT; nothing for a screen without a list.
     */
    public function showSearchTools(): void
    {
        if ($this->listState === null || $this->filterForm === null) {
            return;
        }
        $state = $this->listState;
        $form = FormMarkup::formOfTheEngine($this->filterForm);
        $form->reset();
        $form->bind(['filter' => ['search' => $state->search()] + $state->filters(), 'list' => ['fullordering' => $state->fullOrdering()]]);

        $search = null;
        $sort = null;
        $filters = [];
        foreach ($form->getFieldset() as $field) {
            $group = (string) $field->group;
            if (\in_array((string) $field->fieldname, self::LEFT_OUT[$group] ?? [], true)) {
                continue;
            }
            if ($group === 'filter' && $field->fieldname === 'search') {
                $search = $field;
            } elseif ($group === 'filter') {
                $filters[] = $field;
            } elseif ($group === 'list' && $field->fieldname === 'fullordering' && $state->definition()->isSortable()) {
                $sort = $field;
            }
        }

        // Clear: the list without its search and its filters, in its sort, on its first page
        $kept = $state->words();
        unset($kept['filter'], $kept['limitstart']);

        // the conditions of a filter which shows only for some values of another (the month of the
        // download log for the period "month"), as Joomla's search tools write them
        $showOn = [];
        foreach ($filters as $field) {
            if ((string) $field->showon !== '') {
                $showOn[(string) $field->id] = (string) wp_json_encode(Field::showOnConditions((string) $field->showon, (string) $field->formControl, (string) $field->group));
            }
        }

        $this->show('list/searchtools', [
            'action' => $this->listUrl([]),
            'clear' => $this->listUrl($kept),
            'search' => $search,
            'filters' => $filters,
            'showon' => $showOn,
            'sort' => $sort,
            'open' => $state->activeFilters() !== [],
        ]);
    }

    /**
     * The heading of a column as a link which sorts the list by it - the current column in the
     * other direction, with the icon of its direction, another column in its first direction -,
     * as Joomla's searchtools.sort. A column the list cannot be sorted by is its label alone.
     */
    public function showSortHeading(string $label, string $column, string $first = 'ASC'): void
    {
        $text = $this->t($label);
        $state = $this->listState;
        if ($state === null || !\in_array($column, $state->definition()->columns, true)) {
            echo esc_html($text);

            return;
        }

        $current = $state->ordering() === $column;
        $icon = $current ? ($state->direction() === 'ASC' ? 'icon-caret-up' : 'icon-caret-down') : '';
        ?><a class="<?php echo esc_attr('js-stools-column-order' . ($current ? ' active' : '')); ?>" href="<?php echo esc_url($this->listUrl($state->withSort($column, $first)->words())); ?>" data-eg-sort="<?php echo esc_attr($column); ?>"><span><?php echo esc_html($text); ?></span><?php if ($icon !== '') : ?><span class="<?php echo esc_attr('ms-1 ' . $icon); ?>" aria-hidden="true"></span><?php endif; ?></a><?php
    }

    /**
     * The footer of the list (snippet list/pagination): where the page stands, and the pages as
     * links which keep the search, the filters and the sort. Nothing for an empty list.
     */
    public function showListFooter(): void
    {
        if ($this->listState === null || $this->listPage === null || $this->listPage->total() === 0) {
            return;
        }
        $page = $this->listPage;

        $this->show('list/pagination', [
            'counter' => $this->t('JLIB_HTML_PAGE_CURRENT_OF_TOTAL', $page->current(), $page->pages()),
            'results' => $this->t('JLIB_HTML_RESULTS_OF', $page->first(), $page->last(), $page->total()),
            'pages' => $this->pageLinks($this->listState, $page),
        ]);
    }

    /**
     * The items of the pager: first and previous, the numbers around the current page, next and
     * last; a step which leads nowhere has no address. None for a list on one page.
     *
     * @return array<int, array{text: string, label: string, url: string, current: bool, icon: string}>
     */
    private function pageLinks(ListState $state, ListPage $page): array
    {
        $pages = $page->pages();
        if ($pages < 2) {
            return [];
        }
        $current = $page->current();
        $to = fn (int $number): string => $this->listUrl($state->withStart($page->startOf($number))->words());
        $step = static fn (string $text, string $icon, string $url): array => ['text' => $text, 'label' => $text, 'url' => $url, 'current' => false, 'icon' => $icon];

        $items = [
            $step($this->t('JLIB_HTML_START'), 'icon-angle-double-left', $current > 1 ? $to(1) : ''),
            $step($this->t('JPREV'), 'icon-angle-left', $current > 1 ? $to($current - 1) : ''),
        ];
        $last = min($pages, max(1, $current - intdiv(self::PAGES_SHOWN, 2)) + self::PAGES_SHOWN - 1);
        $first = max(1, $last - self::PAGES_SHOWN + 1);
        for ($number = $first; $number <= $last; $number++) {
            $items[] = [
                'text' => (string) $number,
                'label' => $number === $current ? $this->t('JLIB_HTML_PAGE_CURRENT_OF_TOTAL', $number, $pages) : $this->t('JLIB_HTML_GOTO_PAGE', $number),
                'url' => $to($number),
                'current' => $number === $current,
                'icon' => '',
            ];
        }
        $items[] = $step($this->t('JNEXT'), 'icon-angle-right', $current < $pages ? $to($current + 1) : '');
        $items[] = $step($this->t('JLIB_HTML_END'), 'icon-angle-double-right', $current < $pages ? $to($pages) : '');

        return $items;
    }

    /**
     * The address of the list with words of its state (ListState::words()), as the dashboard
     * writes it.
     *
     * @param array<string, mixed> $words
     */
    private function listUrl(array $words): string
    {
        $internal = $this->listAddress !== '' ? $this->listAddress : 'index.php?option=com_eventgallery&view=' . $this->screen;
        if ($words !== []) {
            $internal .= '&' . http_build_query($words, '', '&', PHP_QUERY_RFC3986);
        }

        return $this->url($internal, false);
    }

    /** The toolbar the view handed over; null before it did. */
    public function toolbar(): ?Toolbar
    {
        return $this->toolbar;
    }

    /** The title of the screen, as the heading of the page says it: the title of its toolbar. */
    public function title(): string
    {
        return $this->toolbar === null ? '' : $this->t($this->toolbar->title(), ...$this->toolbar->titleArgs());
    }

    /**
     * Prints the screen: the frame of the page - the wrapper with the title, the toolbar and the
     * messages - and the template inside it.
     */
    public function render(): void
    {
        $title = $this->title();
        ?>
        <div class="wrap <?php echo esc_attr(self::WRAPPER); ?>" data-eg-screen="<?php echo esc_attr($this->screen); ?>"
             data-eg-no-selection="<?php echo esc_attr($this->t('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST')); ?>"
             data-eg-upload-base="<?php echo esc_url(rtrim((string) wp_get_upload_dir()['baseurl'], '/') . '/'); ?>"
             data-eg-token-header="<?php echo esc_attr(Container::csrf()->header()); ?>" data-eg-token="<?php echo esc_attr(wp_create_nonce('wp_rest')); ?>"<?php if ($this->hidePassword !== '') : ?> data-eg-hide-password="<?php echo esc_attr($this->hidePassword); ?>"<?php endif; ?>>
            <h1 class="wp-heading-inline eg-admin-title"><?php echo esc_html($title); ?></h1>
            <?php $this->showToolbar(); ?>
            <hr class="wp-header-end">
            <div class="eg-admin-messages" data-eg-messages aria-live="polite">
                <?php Notes::show(); ?>
                <?php foreach ($this->notices as [$kind, $sentence]) : ?>
                    <div class="notice notice-<?php echo esc_attr($kind); ?> inline" data-eg-note="<?php echo esc_attr($kind); ?>"><p><?php echo esc_html($sentence); ?></p></div>
                <?php endforeach; ?>
                <?php foreach ($this->errors as $error) : ?>
                    <div class="notice notice-error inline" data-eg-note="error"><p><?php echo esc_html($error); ?></p></div>
                <?php endforeach; ?>
            </div>
            <?php $this->includeTemplate(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/' . self::TEMPLATES . '/' . $this->template . '.php'); ?>
        </div>
        <?php
    }

    /**
     * Prints the template as it is, without the frame of the page: a template which is a whole
     * document of its own.
     */
    public function document(): void
    {
        $this->includeTemplate(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/' . self::TEMPLATES . '/' . $this->template . '.php');
    }

    /**
     * @var string[] the stylesheets of a template which is a whole document (document()), below the
     *               media folder of the plugin; showStylesheets() prints them
     */
    public array $stylesheets = [];

    /**
     * Prints the stylesheets of a whole document into its head: each registered with WordPress
     * under the handle of the plugin (Frontend\Assets::handle()) and printed by WordPress, with its
     * version. Only these handles: nothing of the dashboard comes with them.
     */
    public function showStylesheets(): void
    {
        $handles = [];
        foreach ($this->stylesheets as $file) {
            $handle = Assets::handle($file);
            if (!wp_style_is($handle, 'registered')) {
                wp_register_style($handle, Assets::address($file), [], Assets::version($file));
            }
            $handles[] = $handle;
        }
        if ($handles !== []) {
            wp_print_styles($handles);
        }
    }

    /**
     * The template without the frame of the page, as a string: the fragment a script of a screen
     * puts into the page (the inline editor of the image list and its answer, Rest\FileEditorRoute).
     * Who sends it filters it once more against what the template prints.
     */
    public function fragment(): string
    {
        ob_start();
        try {
            $this->includeTemplate(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/' . self::TEMPLATES . '/' . $this->template . '.php');
        } finally {
            $html = (string) ob_get_clean();
        }

        return $html;
    }

    /** The buttons of the toolbar, in the order of the definition; nothing without one. */
    private function showToolbar(): void
    {
        if ($this->toolbar === null) {
            return;
        }
        ?>
        <div class="eg-toolbar" role="toolbar" aria-label="<?php echo esc_attr($this->t('JTOOLBAR')); ?>" data-eg-toolbar>
            <?php foreach ($this->toolbar->items() as $item) : ?>
                <?php if ($item['kind'] === 'actions') : ?>
                    <details class="eg-toolbar__actions" data-eg-actions data-eg-list-check>
                        <summary class="btn btn-secondary"><span class="icon-ellipsis-h" aria-hidden="true"></span><?php echo esc_html($this->t((string) $item['label'])); ?></summary>
                        <div class="eg-toolbar__menu">
                            <?php foreach ($item['buttons'] as $button) : ?>
                                <?php $this->showButton($button, 'eg-toolbar__item'); ?>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php elseif ($item['kind'] === 'copy') : ?>
                    <button type="button" class="btn btn-outline-secondary" id="<?php echo esc_attr((string) $item['id']); ?>" data-eg-copy-target="<?php echo esc_attr((string) $item['target']); ?>" aria-describedby="<?php echo esc_attr((string) $item['describedby']); ?>" data-eg-copy-done="<?php echo esc_attr($this->t((string) $item['done'])); ?>"><span class="icon-<?php echo esc_attr((string) ($item['icon'] ?? 'copy')); ?>" aria-hidden="true"></span><?php echo esc_html($this->t((string) $item['label'])); ?></button>
                <?php elseif ($item['kind'] === 'help') : ?>
                    <a class="btn btn-secondary" href="<?php echo esc_url((string) $item['url']); ?>" target="_blank" rel="noopener noreferrer"><span class="icon-question-circle" aria-hidden="true"></span><?php echo esc_html($this->t('JTOOLBAR_HELP')); ?><span class="visually-hidden"> <?php echo esc_html($this->t('JBROWSERTARGET_NEW')); ?></span></a>
                <?php elseif ($item['kind'] === 'options') : ?>
                    <?php // the options of the component, for who may change them: a link to their screen, as Joomla's button leads to com_config ?>
                    <?php if (OptionsScreen::may()) : ?>
                        <a class="btn btn-secondary" href="<?php echo esc_url($this->url(OptionsScreen::INTERNAL, false)); ?>" data-eg-options><span class="icon-options" aria-hidden="true"></span><?php echo esc_html($this->t('JTOOLBAR_OPTIONS')); ?></a>
                    <?php endif; ?>
                <?php else : ?>
                    <?php $this->showButton($item, ''); ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php
    }

    /**
     * One button of the toolbar: a link for `link`, else a button which posts its task.
     *
     * @param array<string, mixed> $button Toolbar::button()
     * @param string               $class  the class of a button in the group, '' for one on its own
     */
    private function showButton(array $button, string $class): void
    {
        [$key, $icon, $style] = self::BUTTONS[$button['kind']] ?? ['', '', 'btn-secondary'];
        // a standard button named as a kind looks as that kind (a Save as `apply`)
        if ($button['kind'] === 'standard' && isset(self::BUTTONS[(string) ($button['name'] ?? '')])) {
            $style = self::BUTTONS[(string) $button['name']][2];
        }
        // a confirm which deletes is red (Clear Log of the download log)
        if (!empty($button['danger'])) {
            $style = 'btn-danger';
        }
        $label = $this->t($button['label'] ?? $key);
        // the question of a confirm which names a count is a plural, the key with _1 for one
        $question = (string) ($button['message'] ?? '');
        if ($question !== '') {
            $args = (array) ($button['messageArgs'] ?? []);
            $question = isset($button['count']) ? $this->plural($question, (int) $button['count'], ...$args) : $this->t($question, ...$args);
        }
        // a button without an icon of its own has the icon of its kind, as Joomla draws it
        $icon = (string) (($button['icon'] ?? '') !== '' ? $button['icon'] : $icon);
        $classes = $class !== '' ? $class : 'btn ' . $style;

        if ($button['kind'] === 'link') {
            ?>
            <a class="<?php echo esc_attr($classes); ?>" href="<?php echo esc_url($this->url((string) $button['url'], false)); ?>"><span class="icon-<?php echo esc_attr($icon); ?>" aria-hidden="true"></span><?php echo esc_html($label); ?></a>
            <?php

            return;
        }
        if ($button['kind'] === 'batch') {
            // opens the content of the template of the page in a dialog of the host script
            ?>
            <button type="button" class="<?php echo esc_attr($classes); ?>" data-eg-batch="<?php echo esc_attr((string) $button['target']); ?>" data-eg-batch-header="<?php echo esc_attr($this->t((string) $button['header'])); ?>" data-eg-close="<?php echo esc_attr($this->t('JLIB_HTML_BEHAVIOR_CLOSE')); ?>"<?php if ($button['listCheck']) : ?> data-eg-list-check<?php endif; ?>><span class="icon-<?php echo esc_attr($icon); ?>" aria-hidden="true"></span><?php echo esc_html($label); ?></button>
            <?php

            return;
        }
        ?>
        <button type="button" class="<?php echo esc_attr($classes); ?>" data-eg-task="<?php echo esc_attr((string) $button['task']); ?>"<?php if ($button['listCheck']) : ?> data-eg-list-check<?php endif; ?><?php if ($question !== '') : ?> data-eg-question="<?php echo esc_attr($question); ?>"<?php endif; ?>><span class="icon-<?php echo esc_attr($icon); ?>" aria-hidden="true"></span><?php echo esc_html($label); ?></button>
        <?php
    }

    protected function snippetPaths(): array
    {
        $plugin = \dirname(EVENTGALLERY_PLUGIN_FILE);

        return [$plugin . '/' . self::TEMPLATES . '/snippets', $plugin . '/app/tmpl/site/snippets'];
    }

    /** The include of a template, with nothing of this method in its scope but $this. */
    private function includeTemplate(string $__template): void
    {
        include $__template;
    }
}
