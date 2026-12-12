<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\View;

defined('ABSPATH') || exit;

/**
 * What a template may ask of the object it is rendered by - $this in a layout, a
 * snippet, a module template or a content plugin template.
 *
 * This is the whole contract between the templates and the platform: a template
 * calls these methods and reads the properties the view prepared, and nothing
 * else. It is why the same template can render on another platform, and it is
 * what a snippet override on a customer's site may rely on
 * (documentation_internal/concepts/theming.md).
 */
interface ViewContextInterface
{
    /**
     * Translates a language key; with arguments as a sprintf format. A null key
     * gives '', as Text::_ did - a template passes values it read from elsewhere,
     * such as the label attribute of a form field.
     */
    public function t(?string $key, mixed ...$args): string;

    /**
     * Translates a key which depends on a count; a null key or count counts as ''/0.
     */
    public function plural(?string $key, ?int $count, mixed ...$args): string;

    /**
     * Turns an internal address (index.php?option=com_eventgallery&view=...) into a URL.
     *
     * @param bool $xhtml    escape & as &amp; (for attributes); false for JavaScript or redirects
     * @param bool $absolute include scheme and host
     *
     * A null address is treated as '', and an address the router cannot build gives
     * '' instead of an error, as Route::_ did in a template.
     */
    public function url(?string $url, bool $xhtml = true, bool $absolute = false): string;

    /**
     * Escapes a value for HTML. The older way to print a value: the output contract
     * (text(), attr(), address(), richText() below) says in which context a value stands,
     * and a template which is converted to it calls esc() no more.
     */
    public function esc(mixed $value): string;

    /**
     * The output contract of the templates (documentation_internal/concepts/output-contract.md):
     * every value a template prints goes through one of the next four methods, which says in
     * which context the value stands, and markup is never printed as a value - a template
     * shows it (show() and its companions below). On Joomla the method escapes for that context; for the
     * WordPress plugin the build writes the function of WordPress in its place (esc_html(),
     * esc_attr(), esc_url(), wp_kses_post()), because the directory of WordPress.org wants to
     * read it where the value is printed.
     *
     * A text between two tags: a translation, a file name, a number. Markup in it is shown as
     * text. A value which holds an entity already (&amp;) is not escaped a second time.
     */
    public function text(mixed $value): string;

    /**
     * A value inside a quoted attribute: a class, a title, a data attribute, a number, a part
     * of a style. Both quotes are escaped; an entity which is there already is not escaped a
     * second time, so a value somebody escaped before prints the same.
     */
    public function attr(mixed $value): string;

    /**
     * An address inside a quoted attribute - href, src, action, data-href. It takes the address
     * as url() hands it out (escaped for an attribute) and the plain one alike, and prints both
     * escaped once.
     */
    public function address(mixed $value): string;

    /**
     * A text an editor of the site wrote, which may hold markup: the title and the caption of
     * an image, the name and the text of an event. Printed as it is stored - the platform
     * decides which markup an editor may write, Joomla with its text filters when the text is
     * saved, WordPress when it is printed.
     */
    public function richText(mixed $text): string;

    /**
     * A text an editor of the site wrote, prepared as the platform prepares such a text for a
     * page (on Joomla the content plugins of the site, which tell the texts apart by $context,
     * e.g. com_eventgallery.event). It is printed through richText(), or through text() after
     * withoutTags().
     */
    public function prepared(mixed $text, string $context): string;

    /**
     * A text without its markup, for a place which holds only text (inside a link, the title
     * of a share dialog). Printed through text().
     */
    public function withoutTags(mixed $text): string;

    /**
     * The hidden input which lets the platform accept a POST of the form.
     */
    public function token(): string;

    /**
     * Renders a snippet from tmpl/snippets (or its override) with the same $this, and returns
     * what it printed. For a template which is not converted to the output contract and for an
     * override; a converted template shows the snippet (show()).
     *
     * @param string $name e.g. cart/lineitem
     * @param array<string, mixed> $values what the caller hands to the snippet, which reads it as $values
     */
    public function snippet(string $name, array $values = []): string;

    /**
     * Prints a snippet where the call stands, with the same $this: the printing twin of
     * snippet(), and the way of the output contract - markup is printed by the template which
     * holds it and is never a value somebody prints. A snippet reads what it shows from the
     * properties the caller set ($this->entry, $this->thumbnail ...), as ever; $values is for a
     * snippet which works like a function (the three below).
     *
     * @param string $name e.g. event/inc/thumb
     * @param array<string, mixed> $values what the caller hands to the snippet, which reads it as $values
     */
    public function show(string $name, array $values = []): void;

    /**
     * Prints an icon of the sprite: the printing twin of icon() (the snippet "icon").
     *
     * @param string $name the glyph, e.g. cart, cart-plus, close, share, download
     * @param string $classes further classes, e.g. eg-icon--sm
     * @param string|null $label a name for an icon which stands alone
     */
    public function showIcon(string $name, string $classes = '', ?string $label = null): void;

    /**
     * Prints a list of attributes inside a tag, a space in front of each: name => value, both
     * escaped for an attribute (the snippet "attributes"). The printing twin of
     * View\Attributes::render(); what a renderer says as a list - the attributes of the
     * lightbox anchor, of a slider (Configuration\Slider::getAttributes()) - reaches the page
     * this way.
     *
     * @param array<string, mixed> $attributes name => value
     */
    public function showAttributes(array $attributes): void;

    /**
     * Prints the <img> of a thumbnail: the printing twin of File::getThumbnailTag(), from the
     * same list (File::getThumbnailAttributes(); the snippet "thumbnail").
     *
     * @param array $options the options of getThumbnailTag(), usually thumbnailOptions()
     */
    public function showThumbnail(\Svenbluege\Component\Eventgallery\Site\Library\Interface\Image $file, array $options = []): void;

    /**
     * Hands the rules of the breakpoint editor for a list to the page: the columns per width of
     * the window, scoped to the container of the page part which renders the list
     * ($this->breakpointScope; nothing in a module, which has no scope). Where the page prints
     * them is the platform's (Port\PageStylesInterface): Joomla prints a style element where the
     * call stands. The twin of Common\CSSRenderer::renderStyleTagIn(), which returns that element.
     *
     * @param string|null $json the breakpoints of the breakpoint editor
     * @param string $list the selector of the list wrapper the columns are written on
     */
    public function showBreakpoints(?string $json, string $list): void;

    /**
     * Prints the control of a form field - its input, select or text area - where the call
     * stands: the context of a control. It takes the field, never its markup: the form engine
     * of the platform made the control and escaped what is in it, and the platform prints it
     * (Port\FormControlsInterface; Joomla as the field renders it, WordPress through wp_kses()
     * with what the engine writes). Anything which is no field of a form of the platform is
     * refused, so no string reaches the page this way.
     *
     * @param object $field a field of a form of the platform
     * @param string|null $errorId the id of the error printed below the control; the control
     *                             is then marked invalid and names it (Helper\FieldMarkup)
     */
    public function showControl(object $field, ?string $errorId = null): void;

    /**
     * The access policy of this page: what the visitor may see, download, buy and
     * share (Library\Access\ImageAccess), with the configuration of the page.
     */
    public function access(): \Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;

    /**
     * The controls a platform may not have yet (offers()): the cart - the cart button of a
     * thumbnail, the tick of the selection and the cart connector, and on a page the mini cart
     * and the buy bar -, the download button of a thumbnail, its share button, a link to the
     * page of an event, and the button of an event page which opens the frontend upload. And
     * what a platform brings to a form: a captcha (the fields of the form of the platform a
     * page does not print by hand, the snippet form/captcha) and the hidden field of the form
     * token (form/token). And the way on from the cart page: its button to the checkout, which a
     * platform without a checkout hides. And the login form of the platform's own user system on
     * the tracking page (`loginform`, trackorder/signinform), which a platform that signs in on a
     * page of its own replaces by links to that page (trackorder/signinlinks).
     */
    public const CONTROLS = ['cart', 'download', 'sharing', 'eventpage', 'upload', 'captcha', 'formtoken', 'checkout', 'loginform'];

    /**
     * Whether the page has a control at all. A control stands on something the platform
     * brings - a cart, a download, a share dialog, a page of the event a link leads to -, and
     * a platform which is not that far says no: the WordPress plugin gets the application
     * slice by slice. A template asks before it shows the snippet of such a control or prints
     * such a link, because that platform carries neither the snippet nor the classes behind
     * it. Joomla has every control.
     *
     * This is not the question whether the visitor may use the control on this page - that is
     * access(), which the snippet of the control asks.
     *
     * @param string $control one of CONTROLS
     */
    public function offers(string $control): bool;

    /**
     * An icon of the sprite as an inline <svg class="eg-icon">: hidden from a screen reader
     * unless a label is given, because the text next to it names the control.
     *
     * @param string $name the glyph, e.g. cart, cart-plus, close, share, download
     * @param string $classes further classes, e.g. eg-icon--sm
     * @param string|null $label a name for an icon which stands alone
     */
    public function icon(string $name, string $classes = '', ?string $label = null): string;

    /**
     * The options of File::getThumbnailTag() for the thumbnail at a position of the list this
     * context renders (Helper\ThumbnailOptions): the sizes of the layout from $options, whether
     * the image loads eagerly, and - with a position - where the image stands in its event,
     * from the paging and the entries of the page.
     *
     * @param int $index the position in the list, counted from 0
     * @param array $options what the layout adds: sizes, or box and crop, class
     * @param bool $withPosition false for the cover of an event or a category, which has no
     *                           position in an event
     */
    public function thumbnailOptions(int $index, array $options = [], bool $withPosition = true): array;
}
