<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Addresses;

use Svenbluege\Component\Eventgallery\Site\Library\Common\FileNameInAddress;
use Svenbluege\Component\Eventgallery\Site\Library\File\FileName;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderName;
use Svenbluege\Component\Eventgallery\Site\Library\Page\NotFound;
use Svenbluege\Component\Eventgallery\Site\Library\Page\PageResult;
use Svenbluege\Eventgallery\WordPress\Frontend\CategoriesList;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressPlacements;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressTaxonomy;

defined('ABSPATH') || exit;

/**
 * What a request asks of Event Gallery: the placement page it leads to and what it names
 * below it - a category below the page of the categories, an event, an image, the number of a
 * page, the size of a page, the password form of an event.
 *
 * WordPress reads the address (the rules of Rules, or the query variables where permalinks
 * are plain) and finds the page; this class reads the variables of Address from the main
 * query, once per request, when WordPress has it ready (the action `wp`). A request which
 * does not lead to a placement page has none (current() is null), whatever variables it
 * carries: on a page which is no placement they mean nothing.
 *
 * It is what the request port of the plugin answers from (Platform\WordPressApplication:
 * `folder`, `file`, `limitstart`, `limit` under the names the application has always used),
 * and what the placements port names as the placement of the request.
 *
 * **Who answers the request.** A page of Event Gallery is assembled by shared code, which
 * says what to do with the request - render this, send the visitor on, not found, refused
 * (Library\Page\PageResult). The code which brings a page to WordPress registers the
 * assembler here (answerWith()): the list of events, the page of an event, the page of an
 * image, each with its step. On `wp` - behind the main query, in front of the head and of the
 * canonical redirect - the first registered answer which is not null becomes the result of
 * the request (result()); whoever prints the page reads it there.
 *
 * **Not found.** An address below a placement page always finds its page: WordPress asks for
 * the page, and the page exists. Only the application knows that the event or the image the
 * address names does not. When the result is Page\NotFound, this class makes the request a
 * 404 of WordPress: the theme prints its 404 template, the status is 404, no cache keeps the
 * answer, and the canonical redirect leaves it alone (Rules::canonical()).
 */
final class PageRequest
{
    /**
     * The highest page number an address is read as: a higher one is this one, which is behind
     * the last page of every list and so not found, and the start of its page still is an int.
     */
    public const MAX_NUMBER = 1000000;

    /** @var self|false|null false: not read yet */
    private static $current = false;

    /** @var array<int, callable(self): ?PageResult> */
    private static array $answers = [];

    private ?PageResult $result = null;

    /** Whether the address names an event by a text which is no folder name (folderOf()): it names none. */
    private bool $namesNoEvent = false;

    /**
     * The category the address names below the page of the categories; 0 for none - and for
     * the category the page starts at, which is the page itself.
     */
    private int $categoryId = 0;

    /** Whether the address names a category by a path no category the page shows has. */
    private bool $namesNoCategory = false;

    /**
     * @param int                  $page      the id of the placement page
     * @param array<string, mixed> $placement its entry of the registry (PlacementRegistry)
     * @param string               $event     the folder name the address names; '' for the placement itself
     * @param string               $file      the name of the file the address names, as it is on the disk
     * @param int                  $number    the number of the page, 1 for the first
     * @param int|null             $limit     the size of a page the address carries, none without
     * @param bool                 $paged     whether the address names a page number at all
     * @param string               $form      what the address shows in place of the event - Address::FORM_PASSWORD -,
     *                                        of the form of an event access page - Address::FORM_CHOOSE - or of
     *                                        the page of an image - Address::FORM_SHARE, the page a shared link opens -, or ''
     * @param string               $password  the password a link carries (Address::VAR_PASSWORD), as it was written
     * @param string               $note      why a form is shown again: one of Address::NOTES, or ''
     * @param string               $image     the part of the address which names the file, as it was
     *                                        written (`IMG_1-jpg`, decoded once and not cleaned): what
     *                                        the page of an image compares with the one address the
     *                                        plugin writes for it; '' for an address which names no image
     * @param string               $step      the step of the checkout page (Address::STEP_CHANGE or
     *                                        STEP_CONFIRM); '' for the review and on every other page
     * @param string               $category  the path of a category the address names below the page
     *                                        of the categories, as it was written (decoded once); ''
     *                                        for none
     */
    private function __construct(
        public readonly int $page,
        public readonly array $placement,
        public readonly string $event,
        public readonly string $file,
        public readonly int $number,
        public readonly ?int $limit,
        private readonly bool $paged,
        public readonly string $form = '',
        public readonly string $password = '',
        public readonly string $note = '',
        public readonly string $image = '',
        public readonly string $step = '',
        public readonly string $category = ''
    ) {
    }

    public static function register(): void
    {
        // early on `wp`: whoever reads the request there finds its result
        add_action('wp', [self::class, 'decide'], 1);
    }

    /**
     * Registers who answers the requests of a kind of page.
     *
     * @param callable(self): ?PageResult $answer the result of the request, or null for a
     *                                            request which is not its to answer
     */
    public static function answerWith(callable $answer): void
    {
        self::$answers[] = $answer;
    }

    /**
     * The request, when it leads to a placement page; null for every other request, in the
     * dashboard, and before WordPress has read the address.
     */
    public static function current(): ?self
    {
        if (self::$current !== false) {
            return self::$current;
        }
        if (!did_action('wp') || is_admin()) {
            return null;
        }

        return self::$current = self::read();
    }

    /**
     * On `wp`: reads the request and asks who answers it.
     */
    public static function decide(): void
    {
        self::$current = false;
        $request = self::current();
        if ($request === null) {
            return;
        }

        if ($request->namesNoEvent) {
            // The address names an event by a text which is no folder name - a way up, markup,
            // a blank at its end: no event, and neither the placement it stands below nor the
            // event which is left once something is taken out of the text is shown in its place.
            $request->result = new NotFound('The address names no event.');
        } elseif ($request->namesNoCategory) {
            // a path no category of the page has: nobody is asked about what stands below it
            $request->result = new NotFound('The address names no category of the page.');
        } elseif ($request->namesAnotherEvent()) {
            // the page of one event shows that event: nobody is asked about another one
            $request->result = new NotFound('No such event.');
        } else {
            foreach (self::$answers as $answer) {
                $result = $answer($request);
                if ($result instanceof PageResult) {
                    $request->result = $result;
                    break;
                }
            }
        }

        if ($request->isNotFound()) {
            global $wp_query;

            $wp_query->set_404();
            // WordPress found the placement page, and a 404 which still holds it is printed
            // with it: a theme without a 404 template runs its loop, a plugin for search
            // engines titles the answer with the page. The answer holds nothing.
            $wp_query->posts = [];
            $wp_query->post = null;
            $wp_query->post_count = 0;
            $wp_query->found_posts = 0;
            $wp_query->max_num_pages = 0;
            $wp_query->current_post = -1;
            $wp_query->queried_object = null;
            $wp_query->queried_object_id = 0;
            status_header(404);
            nocache_headers();
        }
    }

    /**
     * What the application said to the request; null while nothing of the plugin answers
     * this kind of page.
     */
    public function result(): ?PageResult
    {
        return $this->result;
    }

    public function isNotFound(): bool
    {
        return $this->result instanceof NotFound;
    }

    /**
     * What the request shows: `singleimage`, `password` (the password form of an event),
     * `event`, `events`, `categories` (the page of the categories, or a category below it),
     * `eventaccess` (the event access page, with its chooser), `cart` or `orders` (the page of
     * the orders and of the tracking) - the names of the views of the application.
     */
    public function view(): string
    {
        // an address which names an image asks for an image, also where nothing is left of the
        // name once it is cleaned: such an image does not exist, and its event is not shown instead
        if ($this->file !== '' || $this->image !== '') {
            return 'singleimage';
        }
        $view = $this->event !== '' ? 'event' : (string) $this->placement['view'];

        return $view === 'event' && $this->form === Address::FORM_PASSWORD ? 'password' : $view;
    }

    /**
     * Whether the request asks for the page a shared link opens: the address of an image with
     * Address::FORM_SHARE. On the address of anything else the word means nothing.
     */
    public function isShared(): bool
    {
        return $this->form === Address::FORM_SHARE && $this->view() === 'singleimage';
    }

    /**
     * Whether the request asks for one of the two forms about an image - the image by mail or
     * the report -, which the address of an image shows or is posted to (Frontend\ImageForms).
     * On the address of anything else the words mean nothing.
     */
    public function isImageForm(): bool
    {
        return \in_array($this->form, [Address::FORM_SHAREMAIL, Address::FORM_REPORT], true) && $this->view() === 'singleimage';
    }

    /**
     * The folder name of the event of the request: the one its address names, else the event
     * of a placement of one event; '' for a list.
     */
    public function folder(): string
    {
        return $this->event !== '' ? $this->event : (string) $this->placement['folder'];
    }

    /**
     * Whether the address names an event below the page of another event: the page of one
     * event - a placement of the shortcode or block with `mode="page"` - shows that event and
     * no other, as a menu item of one event does on Joomla. Such a request is answered "not
     * found" before anybody is asked about the event it names (decide()): the answer is the
     * same for an event which does not exist, for one the visitor may not see and for one
     * which has an address elsewhere - also for an image, a later page, the password form and
     * the page of a shared link below it. Below a list every event has its address.
     */
    public function namesAnotherEvent(): bool
    {
        return $this->event !== ''
            && $this->placement['view'] === 'event'
            && !PlacementRegistry::shows($this->placement, $this->event);
    }

    /**
     * Whether the address names something below the placement page: a category, an event or a
     * page number.
     */
    public function isBelowThePage(): bool
    {
        return $this->event !== '' || $this->paged || $this->categoryId > 0;
    }

    /**
     * The category the address names below the page of the categories; 0 for none, and for
     * the category the page starts at.
     */
    public function categoryId(): int
    {
        return $this->categoryId;
    }

    /**
     * Whether the request shows a category below the page of the categories - not the page
     * itself, not an event opened in the category: a page of its own, with its own title.
     */
    public function isACategory(): bool
    {
        return $this->categoryId > 0 && $this->view() === 'categories';
    }

    /** The path of the category of the request as the plugin writes it; '' for none. */
    private function categoryPath(): string
    {
        return $this->categoryId > 0 ? (new WordPressTaxonomy())->path($this->categoryId) : '';
    }

    /**
     * The address of the request as the plugin writes it: with the category it was opened in and
     * the form it shows, without a password and without a note - neither belongs to an address
     * somebody keeps.
     */
    public function url(): string
    {
        $category = $this->categoryPath();
        if ($this->view() === 'password') {
            return Address::url($this->page, $this->event, '', 1, null, [Address::VAR_FORM => Address::FORM_PASSWORD], $category);
        }
        if ($this->view() === 'categories') {
            // a list takes no size from its address
            return Address::url($this->page, '', '', $this->number, null, [], $category);
        }
        if ($this->view() === 'eventaccess') {
            return Address::url($this->page, '', '', 1, null, $this->form === Address::FORM_CHOOSE ? [Address::VAR_FORM => Address::FORM_CHOOSE] : []);
        }
        if ($this->view() === 'cart' || $this->view() === 'orders') {
            // the page of the cart: what a code field said the last time is no address somebody keeps -
            // nor is what the tracking form of the orders page said
            return Address::url($this->page);
        }
        if ($this->view() === 'checkout') {
            // the step of the checkout, without the form it was sent to and what the form said
            return Address::url($this->page, '', '', 1, null, $this->step !== '' ? [Address::VAR_STEP => $this->step] : []);
        }
        if ($this->isShared()) {
            return Address::url($this->page, $this->event, $this->file, 1, null, [Address::VAR_FORM => Address::FORM_SHARE], $category);
        }
        if ($this->isImageForm()) {
            return Address::url($this->page, $this->event, $this->file, 1, null, [Address::VAR_FORM => $this->form], $category);
        }

        return Address::url($this->page, $this->event, $this->file, $this->number, $this->limit, [], $category);
    }

    /**
     * The entries of a page of this request: the size its address carries, else the option
     * of the placement - "Max events per page" of a list and of the page of the categories,
     * "Max images per page" of an event. 0 for everything on one page.
     */
    public function size(): int
    {
        if ($this->limit !== null) {
            return $this->limit;
        }
        $options = PlacementRegistry::configuration($this->placement)->getEventsList();

        return max(0, \in_array($this->view(), ['events', 'categories'], true) ? (int) $options->getMaxEventsPerPage() : (int) $options->getMaxImagesPerPage());
    }

    /**
     * What the request carries under a name of the application.
     *
     * @param string $name `folder`, `file`, `view`, `Itemid`, `limit`, `limitstart` (and
     *                     `start`, as Joomla names it in an address), `catid`: the category
     *                     the address names below the page of the categories (none for the
     *                     category the page starts at, which the placement says), `password`: the
     *                     password a link carries, as it was written, and `layout`:
     *                     `minipage` for the page a shared link opens, which the assembler of
     *                     the page of an image asks for (Page\ImagePage), `sharemail` and
     *                     `report` for the two forms about an image
     *
     * @return string|null null for what it does not carry
     */
    public function input(string $name): ?string
    {
        switch ($name) {
            case 'folder':
                return $this->folder() !== '' ? $this->folder() : null;
            case 'file':
                return $this->file !== '' ? $this->file : null;
            case 'view':
                return $this->view();
            case 'Itemid':
                return (string) $this->page;
            case 'catid':
                return $this->categoryId > 0 ? (string) $this->categoryId : null;
            case 'limit':
                return $this->limit !== null ? (string) $this->limit : null;
            case 'limitstart':
            case 'start':
                return $this->number > 1 && $this->size() > 0 ? (string) (($this->number - 1) * $this->size()) : null;
            case 'password':
                return $this->password !== '' ? $this->password : null;
            case 'layout':
                if ($this->isImageForm()) {
                    return $this->form;
                }

                return $this->isShared() ? Address::LAYOUT_MINIPAGE : null;
        }

        return null;
    }

    private static function read(): ?self
    {
        if (!is_page()) {
            return null;
        }
        $page = (int) get_queried_object_id();
        $placement = PlacementRegistry::of($page);
        if ($placement === null) {
            return null;
        }

        $named = self::written(Address::VAR_EVENT);
        $event = self::folderOf($named);
        $written = $event !== '' ? self::written(Address::VAR_IMAGE) : '';
        $image = $event !== '' ? self::fileOf($written) : '';
        $number = self::variable(Address::VAR_PAGE);
        $limit = self::variable(Address::VAR_LIMIT);
        $form = self::variable(Address::VAR_FORM);
        $note = self::variable(Address::VAR_NOTE);
        // a password is what somebody typed: no character of it is taken away - but for the
        // slashes WordPress adds to every variable of a request
        $password = get_query_var(Address::VAR_PASSWORD, '');
        $password = \is_string($password) ? wp_unslash($password) : '';
        // the forms and the notes a page knows are its own: the code field of the cart page says nothing on an event
        $shows = (string) ($placement['view'] ?? '');
        [$forms, $notes] = match ($shows) {
            'cart' => [[Address::FORM_CODE, Address::FORM_CODE_REMOVE], Address::CART_NOTES],
            'checkout' => [[Address::FORM_SAVE, Address::FORM_ORDER], Address::CHECKOUT_NOTES],
            'orders' => [[Address::FORM_TRACK], Address::ORDER_NOTES],
            default => [
                [Address::FORM_PASSWORD, Address::FORM_CHOOSE, Address::FORM_SHARE, Address::FORM_SHAREMAIL, Address::FORM_REPORT],
                \in_array($form, [Address::FORM_SHAREMAIL, Address::FORM_REPORT], true) ? Address::IMAGE_FORM_NOTES : Address::NOTES,
            ],
        };
        $step = $shows === 'checkout' ? self::variable(Address::VAR_STEP) : '';
        // the path of a category means something below the page of the categories only
        $path = $shows === 'categories' ? self::written(Address::VAR_CATEGORY) : '';

        $request = new self(
            $page,
            $placement,
            $event,
            $image,
            max(1, min(self::MAX_NUMBER, (int) $number)),
            ctype_digit($limit) ? (int) $limit : null,
            $number !== '',
            \in_array($form, $forms, true) ? $form : '',
            $password,
            \in_array($note, $notes, true) ? $note : '',
            $written,
            \in_array($step, Address::STEPS, true) && $step !== Address::STEP_REVIEW ? $step : '',
            $path
        );
        $request->namesNoEvent = $named !== '' && $event === '';
        if ($path !== '') {
            [$request->categoryId, $request->namesNoCategory] = self::categoryOf($placement, $path);
        }

        return $request;
    }

    /**
     * The category a path names below a page of the categories, as it was written: the term of
     * the path (WordPressTaxonomy::byPath()), when the page shows it - the category the page
     * starts at or one below it. The category the page starts at is the page itself (0). A path
     * no category has, and a category the page does not show, name no category of the page.
     *
     * @param array<string, mixed> $placement an entry of the registry
     *
     * @return array{0: int, 1: bool} the category, and whether the path names no category of the page
     */
    private static function categoryOf(array $placement, string $path): array
    {
        $id = (new WordPressTaxonomy())->byPath($path);
        if ($id === null || !WordPressPlacements::showsCategory($placement, $id)) {
            return [0, true];
        }

        return [$id === CategoriesList::rootOf($placement) ? 0 : $id, false];
    }

    /**
     * The name of the file a part of an address names (`IMG_1-jpg`, as it was written): the
     * name as it stands in the row of the image, character for character - a blank in front,
     * two blanks in a row, a percent sign with two digits behind it, an ampersand and a
     * bracket are parts of a name (File\FileName), and the cleaning of a line of text
     * (sanitize_text_field()) takes each of them away or changes it. '' for what is no name of
     * a file: a path, a way up, a control character, bytes which are no text. Nothing is
     * taken out of such a name to make one of it: the address names no image.
     *
     * Public for its test: a request which names no image is answered "not found" whatever
     * this answers, because the event has no such row - the rule is asked before the table is.
     */
    public static function fileOf(string $written): string
    {
        if ($written === '') {
            return '';
        }
        $file = FileNameInAddress::decode($written);

        return FileName::isOne($file) ? $file : '';
    }

    /**
     * The folder name of the event a part of an address names, as it was written: the name as
     * it stands in the row of the event, character for character - a blank inside, a bracket,
     * `+`, `&`, `#`, a percent sign with two digits behind it and an umlaut are parts of a
     * name (Folder\FolderName), and the cleaning of a line of text (sanitize_text_field())
     * takes some of them away or changes them. '' for what is no folder name: a path, a way
     * up, a control character, markup, bytes which are no text, a dot or a blank at an end.
     * Nothing is taken out of such a text to make a name of it: the address names no event.
     *
     * Public for its test: an address which names no event shows none, whatever this
     * answers, because no row has that name - the rule is asked before the table is.
     */
    public static function folderOf(string $written): string
    {
        return $written !== '' && FolderName::isOne($written) ? $written : '';
    }

    /** A variable of the main query as a line of plain text; '' for none and for a list. */
    private static function variable(string $name): string
    {
        $value = get_query_var($name, '');

        return \is_scalar($value) ? trim(sanitize_text_field((string) $value)) : '';
    }

    /**
     * A name an address carries, as it was written: without the slashes WordPress adds to
     * every variable, and decoded once where it is a part of the path.
     *
     * WordPress hands a rewrite rule the part of the path it matched as the browser sent it,
     * still encoded for an address - `IMG%201-jpg` for the file `IMG 1.jpg`, which the plugin
     * writes that way (Address::url()) -, and decodes nothing; a variable of a query or a
     * body arrives decoded. Read without this, a name with a blank, a bracket or any other
     * character an address encodes named another file, or none: the cleaning of a line of
     * text takes `%20` away. A variable of the query or the body wins over the path
     * (WP::parse_request()), so a name is a part of the path where neither carries it.
     */
    private static function written(string $name): string
    {
        $value = get_query_var($name, '');
        if (!\is_string($value) || $value === '') {
            return '';
        }
        $value = wp_unslash($value);
        if (!filter_has_var(INPUT_GET, $name) && !filter_has_var(INPUT_POST, $name)) {
            $value = rawurldecode($value);
        }

        return $value;
    }
}
