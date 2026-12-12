<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Seo;

use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressDocument;

defined('ABSPATH') || exit;

/**
 * The bridge to the plugins for search engines: what a page of Event Gallery told the
 * document of WordPress (Platform\WordPressDocument), said to Yoast SEO and to Rank Math in
 * the words of their hooks (source/documentation_internal/decisions/wordpress-seo-and-sitemaps.md).
 *
 * An event lives at an address below a page of the site, and that page answers the request.
 * WordPress core asks the document for the title and the canonical address. The two plugins
 * take both away from core and print their own - with a description, Open Graph tags, a
 * Twitter card, breadcrumbs and a schema graph -, and all of it describes the page above:
 * without the bridge every event is a second copy of the list for them, and the second page
 * of a list names the first as its canonical address.
 *
 * **Nothing of it is a dependency.** The document makes the bridge when a page tells it the
 * first thing (register()), and only when one of the plugins is loaded; a site without them,
 * a request which shows no page of Event Gallery, the dashboard and the REST API never load
 * this class. The plugins are spoken to through their filters alone - a filter a new version
 * dropped is a filter nobody calls -, and the one place which is handed an object of theirs
 * asks whether it still has the method.
 *
 * **Which request is answered.** A request **below its page** - the address names an event,
 * an image or a page number - which is no 404 (applies()). The page of the site itself stays
 * the plugin's: its title, its description and its picture are what the site owner wrote
 * into the plugin for that page. One thing is said on every request which told it: the
 * **robots** of the page (saysRobots()), because a page which is refused or stands behind a
 * password says "noindex" wherever it is shown (decision D17).
 *
 * **Two kinds of requests below a page.** Where the address **names an event**
 * (`<list>/event/<folder>/`, with its pages, its password form, its refusal) the page above
 * is another page, and everything is the page's of the request: what it did not say is
 * empty, never borrowed. Where it names **a later page of the page of the site itself**
 * (isAboutThePageAbove(): `<list>/page/2/`, and `<page of one event>/page/2/`) the plugin
 * still describes the right thing - a page of the site which *is* one event is described by
 * what its owner wrote for it, on its first page and on every later one -, and only what
 * names the address is said: the canonical address, `og:url`, the number in the title.
 *
 * This class holds the values, in plain text as the document keeps them. How each plugin
 * wants them - escaped or not, with or without slashes, as a string or an array - is the
 * knowledge of its adapter (YoastSeo, RankMath).
 */
final class Bridge
{
    /** @var array<int, YoastSeo|RankMath> */
    private array $plugins = [];

    private function __construct(private readonly WordPressDocument $document)
    {
    }

    /**
     * Answers the hooks of the plugins for search engines which are loaded, from what the
     * document keeps. Called by the document when a page tells it the first thing.
     *
     * @return self|null null on a site without such a plugin
     */
    public static function register(WordPressDocument $document): ?self
    {
        if (!WordPressDocument::somebodyElsePrintsTheHead()) {
            return null;
        }

        $bridge = new self($document);
        if (YoastSeo::isActive()) {
            $bridge->plugins[] = new YoastSeo($bridge);
        }
        if (RankMath::isActive()) {
            $bridge->plugins[] = new RankMath($bridge);
        }
        foreach ($bridge->plugins as $plugin) {
            $plugin->hook();
        }

        return $bridge;
    }

    /**
     * Takes the answers back: a test which made a document of its own.
     */
    public function unhook(): void
    {
        foreach ($this->plugins as $plugin) {
            $plugin->unhook();
        }
        $this->plugins = [];
    }

    /**
     * Whether the request shows a page of Event Gallery below the page of the site: the head
     * is then the page's, not the head of the page above.
     */
    public function applies(): bool
    {
        $request = PageRequest::current();

        return $request !== null && $request->isBelowThePage() && !is_404();
    }

    /**
     * Whether the request shows a later page of what the page of the site shows itself - of
     * the list of a placement, of the event of a page of one event -, and not an event below
     * a list: the words of the plugin for the page above then describe the request too. The
     * page of an image is never that page: below the page of one event too it is a page of
     * its own, with its own title, picture and trail. Nor is a category below the page of the
     * categories, with its own title and text, and an event opened in it.
     */
    public function isAboutThePageAbove(): bool
    {
        $request = PageRequest::current();
        if ($request === null) {
            return true;
        }
        if ($request->view() === 'singleimage' || $request->categoryId() > 0) {
            return false;
        }

        return $request->event === '' || $request->event === (string) ($request->placement['folder'] ?? '');
    }

    /**
     * Whether the page said robots - which are passed on for every request, also for the page
     * of the site itself.
     */
    public function saysRobots(): bool
    {
        return ($this->document->meta()['robots'] ?? '') !== '' && !is_404();
    }

    /**
     * The whole title of the page: the title the page said, the number of a page behind the
     * first, and the name of the site, joined by the separator - **the separator and the name
     * of the site of the plugin for search engines**, which its adapter reads from the
     * settings of that plugin (the maintainer, 2026-10-13): a site owner who chose a bar
     * between the parts of his titles there gets it between the parts of the title of an
     * event too. The template a site owner wrote for the titles of pages is not asked: it
     * would be filled with the page above.
     *
     * A later page of the page of the site itself - of the list of a placement, of the page
     * of one event - keeps the title the plugin made for that page, with its number in front
     * of the name of the site; so does a page which said no title.
     *
     * @param string      $theirs    the title the plugin made
     * @param string      $separator the separator the plugin puts between the parts of a
     *                               title; the hyphen for none
     * @param string|null $site      the name of the site as the plugin writes it into a
     *                               title, plain text; null for the name WordPress has
     */
    public function title(string $theirs, string $separator, ?string $site = null): string
    {
        $separator = ' ' . (trim($separator) !== '' ? trim($separator) : '-') . ' ';
        $number = $this->document->pageNumber();
        $site = $site !== null && trim($site) !== '' ? trim($site) : $this->document->siteName();
        $title = $this->isAboutThePageAbove() ? '' : $this->document->title();

        if ($title !== '') {
            return implode($separator, array_filter([$title, $number, $site], static fn (string $part): bool => $part !== ''));
        }
        if ($number === '') {
            return $theirs;
        }
        // The title of the plugin ends with the name of the site, as plain text (in the schema
        // graph) or as a text for markup, where `&` is `&amp;` (in the title tag).
        foreach ($site !== '' ? array_unique([$site, esc_html($site)]) : [] as $written) {
            if (str_ends_with($theirs, $separator . $written)) {
                return substr($theirs, 0, -\strlen($separator . $written)) . $separator . $number . $separator . $written;
            }
        }

        return $theirs . $separator . $number;
    }

    /**
     * The description of the page; below an event nothing rather than the description of the
     * page above, and on a later page of the page itself the plugin's.
     */
    public function description(string $theirs): string
    {
        return $this->orTheirs($this->document->description(), $theirs);
    }

    /**
     * The address the page is known by: the canonical address it said, else the address of
     * the request as the plugin writes it.
     */
    public function canonical(): string
    {
        $canonical = $this->document->canonical();

        return $canonical !== '' ? $canonical : (string) PageRequest::current()?->url();
    }

    /**
     * An Open Graph property of the page, with what stands in for one it did not say:
     * `og:title` the title, `og:description` the description, `og:url` the canonical address.
     *
     * @param string $property og:title, og:description, og:url, og:type, og:image, og:image:width ...
     * @param string $theirs   what the plugin would print
     */
    public function openGraph(string $property, string $theirs = ''): string
    {
        $said = trim((string) ($this->document->openGraph()[$property] ?? ''));
        if ($property === 'og:url') {
            // the one property which names the address: also on a later page of the page itself
            return $said !== '' && !$this->isAboutThePageAbove() ? $said : $this->canonical();
        }
        if ($this->isAboutThePageAbove()) {
            return $theirs;
        }
        if ($said !== '') {
            return $said;
        }

        switch ($property) {
            case 'og:title':
                return $this->document->title();
            case 'og:description':
                return $this->document->description();
        }

        return $theirs;
    }

    /**
     * The picture of the page for who shares it.
     *
     * @return array{url: string, width?: int, height?: int, alt?: string, type?: string}|null null for a page which said none
     */
    public function image(): ?array
    {
        if ($this->isAboutThePageAbove()) {
            return null;
        }
        $said = $this->document->openGraph();
        $url = trim((string) ($said['og:image'] ?? ''));
        if ($url === '') {
            return null;
        }

        $image = ['url' => $url];
        foreach (['width', 'height'] as $size) {
            if ((int) ($said['og:image:' . $size] ?? 0) > 0) {
                $image[$size] = (int) $said['og:image:' . $size];
            }
        }
        foreach (['alt', 'type'] as $text) {
            if (trim((string) ($said['og:image:' . $text] ?? '')) !== '') {
                $image[$text] = trim((string) $said['og:image:' . $text]);
            }
        }

        return $image;
    }

    /** The kind of Twitter card the page said (`summary_large_image`), else the plugin's. */
    public function twitterCard(string $theirs): string
    {
        $said = (string) ($this->document->meta()['twitter:card'] ?? '');

        return $said !== '' && !$this->isAboutThePageAbove() ? $said : $theirs;
    }

    /**
     * The steps the page adds behind the trail to the page of the site. The last step of a
     * page has no address of its own in the document: it is the page, at its canonical address.
     * None on a later page of the page of the site itself: the trail of the plugin ends with
     * that page, which is the page.
     *
     * @return array<int, array{name: string, url: string}>
     */
    public function breadcrumbs(): array
    {
        $crumbs = [];
        foreach ($this->isAboutThePageAbove() ? [] : $this->document->breadcrumbs() as $crumb) {
            if (trim($crumb['name']) === '') {
                continue;
            }
            $crumbs[] = ['name' => trim($crumb['name']), 'url' => $crumb['url'] !== '' ? $crumb['url'] : $this->canonical()];
        }

        return $crumbs;
    }

    /**
     * The robots of the page over those of the plugin, as the document says them to WordPress.
     *
     * @param array<string, true|string> $robots directive => true or a value (`max-snippet` => `-1`)
     *
     * @return array<string, true|string>
     */
    public function robots(array $robots): array
    {
        $merged = $this->document->robots($robots);

        return \is_array($merged) ? $merged : $robots;
    }

    /**
     * A text of the page for a hook whose plugin strips tags from the answer and prints it
     * escaped without escaping twice: a `<` of a name would be gone, so the text goes in
     * escaped.
     */
    public static function escaped(string $text): string
    {
        return esc_html($text);
    }

    /**
     * The plugin's value where the page above still describes the request - a later page of
     * its list, of its event -, and below an event what the page said, be it nothing.
     */
    private function orTheirs(string $ours, string $theirs): string
    {
        return $this->isAboutThePageAbove() ? $theirs : $ours;
    }
}
