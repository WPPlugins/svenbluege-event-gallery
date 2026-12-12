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
 * The bridge to Rank Math: its hooks, answered with what the page of the request said
 * (Bridge). The names were read in Rank Math 1.0.280 (`includes/frontend/paper/class-paper.php`,
 * `includes/opengraph`, `includes/frontend/class-breadcrumbs.php`), and each has a test which
 * fails without it (`SeoBridgeTest`).
 *
 * | Hook                                             | Carries                                  |
 * |--------------------------------------------------|------------------------------------------|
 * | `rank_math/frontend/title`                       | the title, the page number, the name of the site |
 * | `rank_math/frontend/description`                 | the description                          |
 * | `rank_math/frontend/canonical`                   | the canonical address                    |
 * | `rank_math/frontend/robots`                      | the robots of the page - on every request which said them |
 * | `rank_math/opengraph/url`, `rank_math/opengraph/type` | `og:url`, `og:type`                 |
 * | `rank_math/opengraph/facebook/og_title`, `/og_description` | the Open Graph texts           |
 * | `rank_math/opengraph/facebook/image`, `/image_array` | the picture of the page, and it alone, with its size |
 * | `rank_math/opengraph/twitter/twitter_title`, `/twitter_description`, `/image`, `/card_type` | the Twitter card |
 * | `rank_math/frontend/breadcrumb/items`            | the steps of the page behind the trail to the page above |
 * | `rank_math/json_ld`                              | the description of the piece which describes the page (`Article`) |
 *
 * **The rest of the schema needs no hook.** Rank Math makes the address, the id and the name
 * of its `WebPage` piece, the id of its `BreadcrumbList` and the headline of its `Article`
 * from the canonical address and the title it prints - which are answered here -, and the
 * list from the trail; its `WebPage` has no description on any page. The description of the
 * `Article` is the one it prints while there is one, and else the words of the page above.
 *
 * Rank Math strips tags and slashes from a title and a description and prints them escaped
 * without escaping twice, so those go in escaped and slashed; a property of a card and the
 * name of a breadcrumb are escaped by Rank Math where they are printed, and go in plain.
 *
 * Rank Math prints no canonical address for a page which says `noindex`, and it takes every
 * filter of `wp_robots` away when it starts: the robots of a page reach a visitor of such a
 * site through this class alone.
 *
 * **The separator and the name of the site** of a title are those of Rank Math, read through
 * its class for other plugins, `RankMath\Helper`: `get_settings('titles.title_separator')` -
 * the separator of *Titles & Meta - Global Meta* - and `get_site_name()`. No variable of its
 * title templates is asked for them, and the setting is taken as it is stored: a site which
 * changes the separator with the filter of Rank Math (`rank_math/settings/title_separator`)
 * and not in its settings keeps the stored one in the title of an event. A version without
 * the class or the method, or one which answers with an error, leaves the hyphen and the
 * name WordPress has.
 */
final class RankMath
{
    /** @var array<string, string> the hook => the method which answers it */
    private const HOOKS = [
        'rank_math/frontend/title' => 'title',
        'rank_math/frontend/description' => 'description',
        'rank_math/frontend/canonical' => 'canonical',
        'rank_math/frontend/robots' => 'robots',
        'rank_math/opengraph/url' => 'openGraphUrl',
        'rank_math/opengraph/type' => 'openGraphType',
        'rank_math/opengraph/facebook/og_title' => 'openGraphTitle',
        'rank_math/opengraph/facebook/og_description' => 'openGraphDescription',
        'rank_math/opengraph/facebook/image' => 'image',
        'rank_math/opengraph/facebook/image_array' => 'imageSize',
        'rank_math/opengraph/twitter/twitter_title' => 'openGraphTitle',
        'rank_math/opengraph/twitter/twitter_description' => 'openGraphDescription',
        'rank_math/opengraph/twitter/image' => 'image',
        'rank_math/opengraph/twitter/card_type' => 'twitterCard',
        'rank_math/frontend/breadcrumb/items' => 'breadcrumbs',
        'rank_math/json_ld' => 'schema',
    ];

    /** Behind Rank Math, which connects the pieces of its graph at 99. */
    private const SCHEMA_PRIORITY = 100;

    public function __construct(private readonly Bridge $bridge)
    {
    }

    public static function isActive(): bool
    {
        return \defined('RANK_MATH_VERSION');
    }

    public function hook(): void
    {
        foreach (self::HOOKS as $hook => $method) {
            add_filter($hook, [$this, $method], $method === 'schema' ? self::SCHEMA_PRIORITY : 10);
        }
    }

    public function unhook(): void
    {
        foreach (self::HOOKS as $hook => $method) {
            remove_filter($hook, [$this, $method], $method === 'schema' ? self::SCHEMA_PRIORITY : 10);
        }
    }

    /** @param mixed $title */
    public function title($title)
    {
        if (!$this->bridge->applies()) {
            return $title;
        }

        return wp_slash(Bridge::escaped($this->bridge->title(\is_string($title) ? $title : '', $this->separator(), $this->siteName())));
    }

    /** @param mixed $description */
    public function description($description)
    {
        if (!$this->bridge->applies()) {
            return $description;
        }

        return wp_slash(Bridge::escaped($this->bridge->description(\is_string($description) ? $description : '')));
    }

    /** @param mixed $canonical */
    public function canonical($canonical)
    {
        return $this->bridge->applies() ? $this->bridge->canonical() : $canonical;
    }

    /**
     * @param mixed $robots `index` => `index` or `noindex`, `follow` => `follow` or `nofollow`,
     *                      and a directive under its own name (`noarchive` => `noarchive`)
     */
    public function robots($robots)
    {
        if (!\is_array($robots) || !$this->bridge->saysRobots()) {
            return $robots;
        }

        $directives = [];
        foreach ($robots as $directive) {
            if (!\is_string($directive) || trim($directive) === '') {
                continue;
            }
            [$name, $value] = array_pad(explode(':', trim($directive), 2), 2, null);
            $directives[$name] = $value === null ? true : $value;
        }

        $said = [];
        foreach ($this->bridge->robots($directives) as $name => $value) {
            $key = \in_array($name, ['noindex', 'nofollow'], true) ? substr($name, 2) : $name;
            $said[$key] = $value === true ? $name : $name . ':' . $value;
        }

        // Rank Math prints them in the order of the array: index and follow in front
        return array_merge(array_intersect_key(['index' => '', 'follow' => ''], $said), $said);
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
     * `og:title` and `twitter:title`.
     *
     * @param mixed $title
     */
    public function openGraphTitle($title)
    {
        return $this->bridge->applies() ? $this->bridge->openGraph('og:title', \is_string($title) ? $title : '') : $title;
    }

    /**
     * `og:description` and `twitter:description`.
     *
     * @param mixed $description
     */
    public function openGraphDescription($description)
    {
        return $this->bridge->applies() ? $this->bridge->openGraph('og:description', \is_string($description) ? $description : '') : $description;
    }

    /**
     * On the filter every picture passes before Rank Math adds it: each becomes the picture
     * of the page, and Rank Math keeps one address once - so the pictures of the page above
     * are not printed below it. A page above without a picture passes the filter too, with an
     * empty address. What the filter answers is taken as it is; a picture which is handed to
     * Rank Math with its address (the action `add_images`) is checked by the ending of its
     * file name, and the address of a thumbnail of Event Gallery has none
     * (`/?eventgallery_thumbnail=1&...`).
     *
     * @param mixed $url
     */
    public function image($url)
    {
        $image = $this->bridge->applies() ? $this->bridge->image() : null;

        return $image !== null ? $image['url'] : $url;
    }

    /**
     * On the filter of the whole picture, behind image(): the width, the height and the
     * alternative text the page said, for the picture of the page. A picture without an
     * alternative text gets the title of the page above from Rank Math; here it gets the
     * title of the page.
     *
     * @param mixed $attachment `url`, and `width`, `height`, `alt`, `type` where Rank Math knows them
     */
    public function imageSize($attachment)
    {
        $image = $this->bridge->applies() ? $this->bridge->image() : null;
        if ($image === null || !\is_array($attachment) || ($attachment['url'] ?? '') !== $image['url']) {
            return $attachment;
        }

        return $image + ['alt' => $this->bridge->openGraph('og:title')];
    }

    /** @param mixed $card */
    public function twitterCard($card)
    {
        return $this->bridge->applies() ? $this->bridge->twitterCard(\is_string($card) ? $card : '') : $card;
    }

    /**
     * @param mixed $crumbs the trail to the page of the site, each step its name and its address
     */
    public function breadcrumbs($crumbs)
    {
        if (!\is_array($crumbs) || !$this->bridge->applies()) {
            return $crumbs;
        }
        foreach ($this->bridge->breadcrumbs() as $crumb) {
            $crumbs[] = [$crumb['name'], $crumb['url'], 'hide_in_schema' => false];
        }

        return $crumbs;
    }

    /**
     * The schema graph: the piece which describes the page - an `Article` for a page of the
     * site, the piece which names the `WebPage` as what it is the main entity of - takes its
     * description from the words of the page above when the page of the request has none.
     * Below an event it then has none.
     *
     * @param mixed $pieces the pieces of the graph by their names
     */
    public function schema($pieces)
    {
        if (!\is_array($pieces) || !$this->bridge->applies()) {
            return $pieces;
        }

        foreach ($pieces as $name => $piece) {
            if (!\is_array($piece) || !isset($piece['mainEntityOfPage'], $piece['description']) || !\is_string($piece['description'])) {
                continue;
            }
            $description = $this->bridge->description($piece['description']);
            if ($description !== '') {
                $pieces[$name]['description'] = $description;
            } else {
                unset($pieces[$name]['description']);
            }
        }

        return $pieces;
    }

    /**
     * The separator of the titles of the site, from the settings of Rank Math.
     */
    private function separator(): string
    {
        $separator = '';
        if (\is_callable(['RankMath\\Helper','get_settings'])) {
            try {
                $separator = \call_user_func(['RankMath\\Helper','get_settings'], 'titles.title_separator', '-');
            } catch (\Throwable $ignored) {
                // a version which keeps its settings another way: the hyphen
            }
        }

        return \is_string($separator) && trim($separator) !== '' ? wp_specialchars_decode($separator, ENT_QUOTES) : '-';
    }

    /**
     * The name of the site as Rank Math writes it into a title, plain text: the name of the
     * site of WordPress without markup. '' where Rank Math does not say - the bridge then
     * takes the name WordPress has.
     */
    private function siteName(): string
    {
        $name = '';
        if (\is_callable(['RankMath\\Helper','get_site_name'])) {
            try {
                $name = \call_user_func(['RankMath\\Helper','get_site_name']);
            } catch (\Throwable $ignored) {
                // the name WordPress has
            }
        }

        // the option holds the name with its entities, as a text for markup
        return \is_string($name) ? trim(wp_specialchars_decode($name, ENT_QUOTES)) : '';
    }
}
