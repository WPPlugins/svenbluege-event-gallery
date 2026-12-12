<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Seo;

defined('ABSPATH') || exit;

/**
 * The bridge to Yoast SEO: its hooks, answered with what the page of the request said
 * (Bridge). The names were read in Yoast SEO 28.6 (`src/presenters`, `src/generators`,
 * `src/presentations/indexable-presentation.php`), and each has a test which fails without
 * it (`SeoBridgeTest`).
 *
 * | Hook                          | Carries                                                    |
 * |-------------------------------|------------------------------------------------------------|
 * | `wpseo_title`                 | the title, the page number, the name of the site           |
 * | `wpseo_metadesc`              | the description                                            |
 * | `wpseo_canonical`             | the canonical address                                      |
 * | `wpseo_robots`                | the robots of the page - on every request which said them  |
 * | `wpseo_opengraph_title`, `_desc`, `_url`, `_type` | the Open Graph properties              |
 * | `wpseo_add_opengraph_images`  | the picture of the page, in front of those of the page above |
 * | `wpseo_twitter_title`, `_description`, `_image`, `wpseo_twitter_card_type` | the Twitter card |
 * | `wpseo_breadcrumb_links`      | the steps of the page behind the trail to the page above   |
 * | `wpseo_schema_webpage`        | address, id, name and description of the `WebPage` piece   |
 * | `wpseo_schema_breadcrumb`     | the id of the `BreadcrumbList` piece, and plain names      |
 *
 * What Yoast SEO does with an answer decides how it is given: it strips tags from a title
 * and a description and prints them escaped without escaping twice, so those go in escaped
 * (a `<` of a name would be gone); it takes the slashes off a description; it prints the text
 * of a breadcrumb as markup, so that is escaped here; and the schema is JSON, plain text.
 *
 * Yoast SEO prints no canonical address for a page which says `noindex`: that is its rule,
 * and it holds for a page of Event Gallery too.
 *
 * **The separator and the name of the site** of a title are those of Yoast SEO, read
 * through its surface for other plugins, `YoastSEO()->helpers`:
 * `options->get_title_separator()` - the separator of *Settings - Site basics*, with the
 * filter Yoast SEO has for it - and `site->get_site_name()`. No variable of its title
 * templates is asked for them. A version without that surface, or one which answers with an
 * error, leaves the hyphen and the name WordPress has.
 */
final class YoastSeo
{
    /** @var array<string, string> the hook => the method which answers it */
    private const HOOKS = [
        'wpseo_title' => 'title',
        'wpseo_metadesc' => 'description',
        'wpseo_canonical' => 'canonical',
        'wpseo_robots' => 'robots',
        'wpseo_opengraph_title' => 'openGraphTitle',
        'wpseo_opengraph_desc' => 'openGraphDescription',
        'wpseo_opengraph_url' => 'openGraphUrl',
        'wpseo_opengraph_type' => 'openGraphType',
        'wpseo_add_opengraph_images' => 'openGraphImages',
        'wpseo_twitter_title' => 'twitterTitle',
        'wpseo_twitter_description' => 'twitterDescription',
        'wpseo_twitter_image' => 'twitterImage',
        'wpseo_twitter_card_type' => 'twitterCard',
        'wpseo_breadcrumb_links' => 'breadcrumbs',
        'wpseo_schema_webpage' => 'schemaWebPage',
        'wpseo_schema_breadcrumb' => 'schemaBreadcrumb',
    ];

    public function __construct(private readonly Bridge $bridge)
    {
    }

    public static function isActive(): bool
    {
        return \defined('WPSEO_VERSION');
    }

    public function hook(): void
    {
        foreach (self::HOOKS as $hook => $method) {
            add_filter($hook, [$this, $method]);
        }
    }

    public function unhook(): void
    {
        foreach (self::HOOKS as $hook => $method) {
            remove_filter($hook, [$this, $method]);
        }
    }

    /** @param mixed $title */
    public function title($title)
    {
        if (!$this->bridge->applies()) {
            return $title;
        }

        return Bridge::escaped($this->bridge->title(\is_string($title) ? $title : '', $this->separator(), $this->siteName()));
    }

    /** @param mixed $description */
    public function description($description)
    {
        if (!$this->bridge->applies()) {
            return $description;
        }

        // Yoast SEO takes the slashes off
        return wp_slash(Bridge::escaped($this->bridge->description(\is_string($description) ? $description : '')));
    }

    /** @param mixed $canonical */
    public function canonical($canonical)
    {
        return $this->bridge->applies() ? $this->bridge->canonical() : $canonical;
    }

    /**
     * @param mixed $robots `index, follow, max-image-preview:large`; false for "noindex, nofollow"
     */
    public function robots($robots)
    {
        if (!\is_string($robots) || !$this->bridge->saysRobots()) {
            return $robots;
        }

        $directives = [];
        foreach (explode(',', $robots) as $directive) {
            [$name, $value] = array_pad(explode(':', trim($directive), 2), 2, null);
            if ($name !== '') {
                $directives[$name] = $value === null ? true : $value;
            }
        }

        $said = [];
        foreach ($this->bridge->robots($directives) as $name => $value) {
            $said[] = $value === true ? $name : $name . ':' . $value;
        }

        return implode(', ', $said);
    }

    /** @param mixed $title */
    public function openGraphTitle($title)
    {
        if (!$this->bridge->applies()) {
            return $title;
        }

        return Bridge::escaped($this->bridge->openGraph('og:title', \is_string($title) ? $title : ''));
    }

    /** @param mixed $description */
    public function openGraphDescription($description)
    {
        if (!$this->bridge->applies()) {
            return $description;
        }

        return wp_slash(Bridge::escaped($this->bridge->openGraph('og:description', \is_string($description) ? $description : '')));
    }

    /** @param mixed $url */
    public function openGraphUrl($url)
    {
        return $this->bridge->applies() ? $this->bridge->openGraph('og:url') : $url;
    }

    /** @param mixed $type */
    public function openGraphType($type)
    {
        return $this->bridge->applies() ? $this->bridge->openGraph('og:type', \is_string($type) ? $type : '') : $type;
    }

    /**
     * Yoast SEO collects the pictures of a page in a container and hands it round before it
     * adds its own: the picture of the page goes in first, which is the one a network shows.
     *
     * @param mixed $images Yoast\WP\SEO\Values\Open_Graph\Images
     */
    public function openGraphImages($images)
    {
        $image = $this->bridge->applies() ? $this->bridge->image() : null;
        if ($image !== null && \is_object($images) && \is_callable([$images, 'add_image'])) {
            $images->add_image($image);
        }

        return $images;
    }

    /** @param mixed $title */
    public function twitterTitle($title)
    {
        return $this->bridge->applies() ? $this->bridge->openGraph('og:title', \is_string($title) ? $title : '') : $title;
    }

    /** @param mixed $description */
    public function twitterDescription($description)
    {
        return $this->bridge->applies() ? $this->bridge->openGraph('og:description', \is_string($description) ? $description : '') : $description;
    }

    /** @param mixed $image */
    public function twitterImage($image)
    {
        $ours = $this->bridge->applies() ? $this->bridge->image() : null;

        return $ours !== null ? $ours['url'] : $image;
    }

    /** @param mixed $card */
    public function twitterCard($card)
    {
        return $this->bridge->applies() ? $this->bridge->twitterCard(\is_string($card) ? $card : '') : $card;
    }

    /**
     * @param mixed $links the trail to the page of the site, each step `url` and `text` - the
     *                     text is printed as markup
     */
    public function breadcrumbs($links)
    {
        if (!\is_array($links) || !$this->bridge->applies()) {
            return $links;
        }
        foreach ($this->bridge->breadcrumbs() as $crumb) {
            $links[] = ['url' => $crumb['url'], 'text' => Bridge::escaped($crumb['name'])];
        }

        return $links;
    }

    /**
     * The `WebPage` piece of the schema graph. Yoast SEO makes its address and its id from the
     * address of the page above, and names its breadcrumbs and the target of its "read" action
     * by that address too.
     *
     * @param mixed $piece
     */
    public function schemaWebPage($piece)
    {
        if (!\is_array($piece) || !$this->bridge->applies()) {
            return $piece;
        }

        $url = $this->bridge->canonical();
        $theirs = \is_string($piece['url'] ?? null) ? $piece['url'] : '';
        $piece['url'] = $url;
        if (!isset($piece['@id']) || $piece['@id'] === $theirs) {
            $piece['@id'] = $url;
        }
        $piece['name'] = $this->bridge->title(\is_string($piece['name'] ?? null) ? $piece['name'] : '', $this->separator(true), $this->siteName());

        $description = $this->bridge->description(\is_string($piece['description'] ?? null) ? $piece['description'] : '');
        if ($description !== '') {
            $piece['description'] = $description;
        } else {
            unset($piece['description']);
        }

        if (isset($piece['breadcrumb']['@id'])) {
            $piece['breadcrumb']['@id'] = $this->breadcrumbId();
        }
        if (isset($piece['potentialAction']) && \is_array($piece['potentialAction']) && $theirs !== '') {
            array_walk_recursive($piece['potentialAction'], static function (&$value) use ($theirs, $url): void {
                if ($value === $theirs) {
                    $value = $url;
                }
            });
        }

        return $piece;
    }

    /**
     * The `BreadcrumbList` piece: the list of this address is another list than the one of the
     * page above, so it has an id of its own; and the names of the steps of the page are plain
     * text here, where the trail a visitor reads has them escaped.
     *
     * @param mixed $piece
     */
    public function schemaBreadcrumb($piece)
    {
        if (!\is_array($piece) || !$this->bridge->applies()) {
            return $piece;
        }

        $piece['@id'] = $this->breadcrumbId();
        $plain = [];
        foreach ($this->bridge->breadcrumbs() as $crumb) {
            $plain[Bridge::escaped($crumb['name'])] = $crumb['name'];
        }
        foreach ((array) ($piece['itemListElement'] ?? []) as $index => $item) {
            if (\is_array($item) && \is_string($item['name'] ?? null) && isset($plain[$item['name']])) {
                $piece['itemListElement'][$index]['name'] = $plain[$item['name']];
            }
        }

        return $piece;
    }

    private function breadcrumbId(): string
    {
        return $this->bridge->canonical() . '#breadcrumb';
    }

    /**
     * The separator of the titles of the site, as Yoast SEO is set: what its settings hold -
     * an entity for most of them (`&ndash;`, `&bull;`) -, with its filter
     * `wpseo_replacements_filter_sep` applied.
     *
     * @param bool $plain as a character, for a text which is no markup
     */
    private function separator(bool $plain = false): string
    {
        $separator = '';
        try {
            $options = self::helpers()?->options;
            if (\is_object($options) && \is_callable([$options, 'get_title_separator'])) {
                $separator = $options->get_title_separator();
            }
        } catch (\Throwable $ignored) {
            // a version which keeps its settings another way: the hyphen
        }
        $separator = \is_string($separator) ? trim($separator) : '';
        if ($separator === '') {
            $separator = '-';
        }

        return $plain ? html_entity_decode($separator, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $separator;
    }

    /**
     * The name of the site as Yoast SEO writes it into a title, plain text: the name of the
     * site of WordPress without markup. '' where Yoast SEO does not say - the bridge then
     * takes the name WordPress has.
     */
    private function siteName(): string
    {
        $name = '';
        try {
            $site = self::helpers()?->site;
            if (\is_object($site) && \is_callable([$site, 'get_site_name'])) {
                $name = $site->get_site_name();
            }
        } catch (\Throwable $ignored) {
            // the name WordPress has
        }

        // the option holds the name with its entities, as a text for markup
        return \is_string($name) ? trim(wp_specialchars_decode($name, ENT_QUOTES)) : '';
    }

    /**
     * The helpers of Yoast SEO, `YoastSEO()->helpers`: the surface it has for other plugins.
     * Null for a version without it. Who asks stands in a `try`: a title is never a reason
     * to fail a page.
     */
    private static function helpers(): ?object
    {
        if (!\function_exists('YoastSEO')) {
            return null;
        }
        $helpers = YoastSEO()->helpers;

        return \is_object($helpers) ? $helpers : null;
    }
}
