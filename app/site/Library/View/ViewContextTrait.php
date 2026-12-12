<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\View;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Common\CSSRenderer;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ThumbnailOptions;
use Svenbluege\Component\Eventgallery\Site\Library\Interface\Image;

defined('ABSPATH') || exit;

/**
 * The one implementation of ViewContextInterface, shared by the site and the
 * administrator view base classes, the module dispatcher and the view context of a
 * content tag (ContentTag\TagContext, which renders the layouts of a tag for the
 * content plugin of Joomla and for the WordPress plugin; until the review of #1894
 * the content plugin carried copies of these methods).
 * Everything goes through the ports in the container; the only thing a using
 * class has to say is where its snippets are (snippetPaths()).
 */
trait ViewContextTrait
{
    private ?SnippetLoader $eventgallerySnippetLoader = null;

    /**
     * The access policy with the configuration of this page ($this->config,
     * which a module or a content tag may have changed - the cart switched
     * off, for one), so that a snippet renders only what the visitor may do.
     */
    public function access(): ImageAccess
    {
        $config = $this->config ?? null;

        return $config instanceof Main ? ImageAccess::getInstance()->withConfig($config) : ImageAccess::getInstance();
    }

    /**
     * Every control: the views, the modules and the content plugin of Joomla use this trait,
     * and Joomla has them all. The view context of a platform which lacks one answers for
     * itself (the WordPress plugin, Frontend\TagView).
     */
    public function offers(string $control): bool
    {
        return true;
    }

    public function t(?string $key, mixed ...$args): string
    {
        return Container::translator()->t((string) $key, ...$args);
    }

    public function plural(?string $key, ?int $count, mixed ...$args): string
    {
        return Container::translator()->plural((string) $key, (int) $count, ...$args);
    }

    public function url(?string $url, bool $xhtml = true, bool $absolute = false): string
    {
        return Container::urlBuilder()->url((string) $url, $xhtml, $absolute);
    }

    public function esc(mixed $value): string
    {
        // ENT_QUOTES, like HtmlView::escape() since Joomla 4
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    // The three contexts which escape do it once (Attributes::escape()): what esc_html(),
    // esc_attr() and esc_url() of WordPress do, which the build writes in their place. esc()
    // escapes an entity again, as HtmlView::escape() does.

    public function text(mixed $value): string
    {
        return Attributes::escape($value);
    }

    public function attr(mixed $value): string
    {
        return Attributes::escape($value);
    }

    public function address(mixed $value): string
    {
        return Attributes::escape($value);
    }

    public function richText(mixed $text): string
    {
        return (string) $text;
    }

    public function prepared(mixed $text, string $context): string
    {
        return Container::textFilter()->prepared((string) $text, $context);
    }

    public function withoutTags(mixed $text): string
    {
        return Container::textFilter()->withoutTags((string) $text);
    }

    public function token(): string
    {
        return Container::csrf()->hiddenField();
    }

    public function snippet(string $name, array $values = []): string
    {
        return $this->snippetLoader()->render($name, $this, $values);
    }

    public function icon(string $name, string $classes = '', ?string $label = null): string
    {
        return Icons::svg($name, $classes, $label);
    }

    // The calls which print. None of them prints itself - this trait is shared code, and
    // shared code holds no markup: each shows a snippet, a template which prints every value
    // through a context, or hands its rules or the control of a form field to the platform.

    public function show(string $name, array $values = []): void
    {
        $this->snippetLoader()->show($name, $this, $values);
    }

    public function showIcon(string $name, string $classes = '', ?string $label = null): void
    {
        $this->show('icon', ['attributes' => Icons::attributes($classes, $label), 'href' => Icons::href($name)]);
    }

    public function showAttributes(array $attributes): void
    {
        $this->show('attributes', $attributes);
    }

    public function showThumbnail(Image $file, array $options = []): void
    {
        $this->show('thumbnail', $file->getThumbnailAttributes($options));
    }

    public function showBreakpoints(?string $json, string $list): void
    {
        $rules = CSSRenderer::rulesIn($this->breakpointScope ?? null, $json, $list);
        if ($rules !== '') {
            Container::pageStyles()->show($rules);
        }
    }

    public function showControl(object $field, ?string $errorId = null): void
    {
        Container::formControls()->show($field, $errorId);
    }

    /**
     * The older name of snippet(). Kept because snippet overrides on customer
     * sites and older code call it; new code uses snippet().
     *
     * @param string $tpl
     * @return string
     */
    public function loadSnippet($tpl)
    {
        return $this->snippet((string) $tpl);
    }

    public function thumbnailOptions(int $index, array $options = [], bool $withPosition = true): array
    {
        $eager = (int) ($this->eagerThumbnails ?? ThumbnailOptions::EAGER);
        if (!$withPosition) {
            return ThumbnailOptions::cover($index, $eager, $options);
        }

        // the paging of the list as a value of the application; a page which sets only the
        // pagination of Joomla (an override of a site, a view of another extension) is read as before
        $paging = $this->paging ?? null;
        $pageNav = $this->pageNav ?? null;
        $count = $paging instanceof Paging ? $paging->total() : (int) ($pageNav->total ?? 0);
        $start = $paging instanceof Paging ? $paging->start() : (int) ($pageNav->limitstart ?? 0);
        if ($count <= 0) {
            $count = is_countable($this->entries ?? null) ? count($this->entries) : 0;
        }

        return ThumbnailOptions::of($index, $start, $count, $eager, $options);
    }

    protected function snippetLoader(): SnippetLoader
    {
        if ($this->eventgallerySnippetLoader === null) {
            $this->eventgallerySnippetLoader = new SnippetLoader($this->snippetPaths());
        }

        return $this->eventgallerySnippetLoader;
    }

    /**
     * @return string[] the folders snippets are looked for in, first hit wins
     */
    abstract protected function snippetPaths(): array;
}
