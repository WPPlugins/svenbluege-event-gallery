<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Port\DocumentInterface;
use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;
use Svenbluege\Eventgallery\WordPress\Seo\Bridge;

defined('ABSPATH') || exit;

/**
 * The document on WordPress: what a page of Event Gallery says about itself - its title, its
 * description, its meta tags, its Open Graph properties, its canonical address, the steps of
 * its breadcrumbs -, kept for the request and printed by WordPress.
 *
 * A page of Event Gallery lives on a page of the site: WordPress and the theme print the
 * head, and without a word of ours an event below the page "Galleries" has the title, the
 * canonical address and the heading of that page (spike K1 of the plan of the WordPress
 * edition measured it). So this class only keeps what it is told, and answers the filters
 * and actions of **WordPress core** with it, each registered when the first thing is told -
 * a request which shows no page of the plugin has none of them:
 *
 * | told                | where WordPress asks                                              |
 * |---------------------|-------------------------------------------------------------------|
 * | the title           | `document_title_parts` (the `<title>`), and `the_title` of the    |
 * |                     | page of the request inside the main loop: the one H1 of the page  |
 * | the page number     | `document_title_parts` ("Page 2"), from the address of the request |
 * | the canonical       | `get_canonical_url` of the page of the request; and no shortlink   |
 * |                     | and no oEmbed link, which would name the page above. A page below |
 * |                     | the page of the site which said none has the address of its request |
 * | `robots`            | `wp_robots`                                                       |
 * | the description, a  | printed on `wp_head` - only while no plugin for search engines is  |
 * | meta tag, an Open   | active (WPSEO_VERSION of Yoast SEO, RANK_MATH_VERSION of Rank      |
 * | Graph property      | Math): they print a description and Open Graph tags of their own, |
 * |                     | and two sets contradict each other                                |
 * | a breadcrumb        | kept (breadcrumbs()): core prints no breadcrumbs                  |
 *
 * While such a plugin is active, a meta tag it has no word for - `keywords` - is still
 * printed here.
 *
 * An empty title is no title: the page of the site keeps its own (the list of events of a
 * placement is that page). Every value is plain text or a plain address, as the port says;
 * it is escaped where it is printed here, and WordPress escapes what it prints.
 *
 * The two plugins for search engines replace the title and the canonical address of core
 * with their own and print descriptions, Open Graph tags, breadcrumbs and schema - all of the
 * page above. A bridge answers their hooks from what this class keeps (Seo\Bridge, with
 * Seo\YoastSeo and Seo\RankMath); it is made with the answers to core, when the first thing
 * is told, and only on a site which has one of the plugins.
 */
final class WordPressDocument implements DocumentInterface
{
    private string $title = '';

    private ?string $description = null;

    /** @var array<string, string> name => content */
    private array $meta = [];

    /** @var array<string, string> property => content */
    private array $openGraph = [];

    private string $canonical = '';

    /** @var array<int, array{name: string, url: string}> */
    private array $breadcrumbs = [];

    private bool $hooked = false;

    /** What answers the plugins for search engines, on a site which has one. */
    private ?Bridge $bridge = null;

    public function siteName(): string
    {
        // the option holds the name with its entities, as a text for markup
        return wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES);
    }

    public function setTitle(string $title): void
    {
        $this->title = trim($title);
        $this->hook();
    }

    /**
     * What the page said; WordPress core knows no description of a page.
     */
    public function description(): string
    {
        return (string) $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = trim($description);
        $this->hook();
    }

    public function setMeta(string $name, string $content): void
    {
        $name = strtolower(trim($name));
        if ($name === '') {
            return;
        }
        if (trim($content) === '') {
            unset($this->meta[$name]);
        } else {
            $this->meta[$name] = trim($content);
        }
        $this->hook();
    }

    public function setOpenGraph(string $property, string $content): void
    {
        $property = trim($property);
        if ($property === '') {
            return;
        }
        if (trim($content) === '') {
            // as a meta tag: nothing is printed for an empty value, and what was said before is taken back
            unset($this->openGraph[$property]);
        } else {
            $this->openGraph[$property] = $content;
        }
        $this->hook();
    }

    public function setCanonical(string $url): void
    {
        $this->canonical = trim($url);
        $this->hook();
    }

    public function addBreadcrumb(string $name, string $url = ''): void
    {
        $this->breadcrumbs[] = ['name' => $name, 'url' => $url];
    }

    /** The title the page said, without the name of the site; '' for none. */
    public function title(): string
    {
        return $this->title;
    }

    /** The canonical address the page said; '' for none. */
    public function canonical(): string
    {
        return $this->canonical;
    }

    /** @return array<string, string> the meta tags the page said, name => content (`robots`, `keywords`, `twitter:card`) */
    public function meta(): array
    {
        return $this->meta;
    }

    /** @return array<string, string> the Open Graph properties the page said, property => content */
    public function openGraph(): array
    {
        return $this->openGraph;
    }

    /**
     * The steps the page added to the breadcrumbs, in their order: for who prints breadcrumbs -
     * a plugin for search engines, a theme. The way to the page of the request is theirs.
     *
     * @return array<int, array{name: string, url: string}> the url is '' for the page itself
     */
    public function breadcrumbs(): array
    {
        return $this->breadcrumbs;
    }

    /**
     * The number of the page of the request as a part of a title - "Page 2" -, '' for a first
     * page and for a request which shows no page of the plugin. WordPress adds it for its own
     * paging, which the addresses of the plugin do not use.
     */
    public function pageNumber(): string
    {
        $number = (int) PageRequest::current()?->number;
        if ($number < 2 || is_404()) {
            return '';
        }

        /* translators: %s: the number of a page of a list */
        return sprintf(__('Page %s', 'svenbluege-event-gallery'), number_format_i18n($number));
    }

    /**
     * Whether a plugin for search engines prints the description and the Open Graph tags of
     * the page itself.
     */
    public static function somebodyElsePrintsTheHead(): bool
    {
        return \defined('WPSEO_VERSION') || \defined('RANK_MATH_VERSION');
    }

    /**
     * Registers the answers to WordPress, once: when the page says the first thing.
     */
    private function hook(): void
    {
        if ($this->hooked) {
            return;
        }
        $this->hooked = true;

        add_filter('document_title_parts', [$this, 'titleParts']);
        add_filter('the_title', [$this, 'heading'], 10, 2);
        add_filter('get_canonical_url', [$this, 'canonicalOf'], 10, 2);
        add_filter('pre_get_shortlink', [$this, 'shortlink'], 10, 2);
        add_filter('oembed_discovery_links', [$this, 'oembedLinks']);
        add_filter('wp_robots', [$this, 'robots']);
        // in front of the styles and scripts, where the meta tags of a page stand
        add_action('wp_head', [$this, 'printHead'], 2);

        // Yoast SEO and Rank Math ask none of these for the title, the canonical address and
        // the robots: they have hooks of their own. A site without them loads no bridge.
        $this->bridge = self::somebodyElsePrintsTheHead() ? Bridge::register($this) : null;
    }

    /**
     * Takes the answers back: a test which made a document of its own.
     */
    public function unhook(): void
    {
        if (!$this->hooked) {
            return;
        }
        $this->hooked = false;

        remove_filter('document_title_parts', [$this, 'titleParts']);
        remove_filter('the_title', [$this, 'heading'], 10);
        remove_filter('get_canonical_url', [$this, 'canonicalOf'], 10);
        remove_filter('pre_get_shortlink', [$this, 'shortlink'], 10);
        remove_filter('oembed_discovery_links', [$this, 'oembedLinks']);
        remove_filter('wp_robots', [$this, 'robots']);
        remove_action('wp_head', [$this, 'printHead'], 2);

        $this->bridge?->unhook();
        $this->bridge = null;
    }

    /**
     * On document_title_parts: the title of the page in place of the title of the page of
     * the site, and the number of a page behind the first - WordPress adds it for its own
     * paging, which the addresses of the plugin do not use.
     *
     * @param mixed $parts title, page, tagline, site
     */
    public function titleParts($parts)
    {
        if (!\is_array($parts)) {
            return $parts;
        }
        if ($this->title !== '') {
            $parts['title'] = $this->title;
        }
        $number = $this->pageNumber();
        if ($number !== '' && !isset($parts['page'])) {
            $numbered = [];
            foreach ($parts as $name => $part) {
                $numbered[$name] = $part;
                if ($name === 'title') {
                    $numbered['page'] = $number;
                }
            }
            $parts = $numbered;
        }

        return $parts;
    }

    /**
     * On the_title: the title of the page where the theme prints the title of the page of
     * the request as the heading of the page - inside the main loop, which is where a classic
     * theme and the post title block of a block theme print it. The title of that page in a
     * menu or in a list of pages stays.
     *
     * @param mixed $title
     * @param mixed $postId
     */
    public function heading($title, $postId = 0)
    {
        $request = PageRequest::current();
        if ($this->title === '' || $request === null || (int) $postId !== $request->page || !in_the_loop() || !is_main_query()) {
            return $title;
        }

        return esc_html($this->title);
    }

    /**
     * On get_canonical_url.
     *
     * @param mixed $url
     * @param mixed $post
     */
    public function canonicalOf($url, $post = null)
    {
        $request = PageRequest::current();
        if ($request === null || !$post instanceof \WP_Post || $post->ID !== $request->page) {
            return $url;
        }
        if ($this->canonical !== '') {
            return $this->canonical;
        }

        // A page below the page of the site which said no canonical address - the page of a
        // refused visitor - is still not the page above: its address is the one of the request.
        return $request->isBelowThePage() && !is_404() ? $request->url() : $url;
    }

    /**
     * On pre_get_shortlink: no shortlink for an address below a page - `?p=<page>` is the page.
     *
     * @param mixed $shortlink
     * @param mixed $postId
     */
    public function shortlink($shortlink, $postId = 0)
    {
        return $this->isBelowItsPage() ? '' : $shortlink;
    }

    /**
     * On oembed_discovery_links: the oEmbed answer of the address would be the page above.
     *
     * @param mixed $links
     */
    public function oembedLinks($links)
    {
        return $this->isBelowItsPage() ? '' : $links;
    }

    /**
     * On wp_robots: the directives the page said (`noindex, follow`), over those of WordPress.
     * A directive takes its opposite out.
     *
     * @param mixed $robots directive => true or a value
     */
    public function robots($robots)
    {
        $said = $this->meta['robots'] ?? '';
        if ($said === '' || !\is_array($robots)) {
            return $robots;
        }

        foreach (explode(',', strtolower($said)) as $directive) {
            $directive = trim($directive);
            if ($directive === '') {
                continue;
            }
            [$name, $value] = array_pad(explode(':', $directive, 2), 2, null);
            $opposite = str_starts_with($name, 'no') ? substr($name, 2) : 'no' . $name;
            unset($robots[$opposite]);
            $robots[$name] = $value === null ? true : trim($value);
        }

        return $robots;
    }

    /**
     * On wp_head: the description, the meta tags and the Open Graph properties of the page.
     * Where a plugin for search engines prints its own description, Open Graph tags and
     * Twitter card - it is told ours by the bridge -, only the meta tags it has no word for.
     */
    public function printHead(): void
    {
        $theirs = self::somebodyElsePrintsTheHead();

        if (!$theirs && (string) $this->description !== '') {
            echo '<meta name="description" content="' . esc_attr((string) $this->description) . '">' . "\n";
        }
        foreach ($this->meta as $name => $content) {
            // WordPress prints the robots itself (robots())
            if ($name !== 'robots' && !($theirs && str_starts_with($name, 'twitter:'))) {
                echo '<meta name="' . esc_attr($name) . '" content="' . esc_attr($content) . '">' . "\n";
            }
        }
        if ($theirs) {
            return;
        }
        foreach ($this->openGraph as $property => $content) {
            echo '<meta property="' . esc_attr($property) . '" content="' . esc_attr($content) . '">' . "\n";
        }
    }

    /** Whether the page of the request stands at an address below the page of the site. */
    private function isBelowItsPage(): bool
    {
        $request = PageRequest::current();

        return $request !== null && $request->isBelowThePage();
    }
}
