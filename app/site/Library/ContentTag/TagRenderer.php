<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\ContentTag;

use Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry;
use Svenbluege\Component\Eventgallery\Site\Library\Access\Decision;
use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Access\Reason;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderList;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ContentTagParser;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ThumbnailOptions;

defined('ABSPATH') || exit;

/**
 * What the content tags show: the images, the title or the text of an event, an image or its
 * title, caption and ID, the locked placeholder of a protected event - or nothing
 * (documentation_internal/concepts/content-plugin.md).
 *
 * The platform brings the tag and the layouts. On Joomla the content plugin hands over the text
 * of an article, whose tags are written {eventgallery event='...'} (replaceIn()), and renders
 * the layouts of the plugin with their overrides. A platform which parses its tags itself - the
 * shortcodes of WordPress - asks for one tag with the values it read (event(), image(); latest()
 * for the latest images, which no tag of Joomla shows). What a
 * tag may show, to whom, with which images and which configuration, is decided here, once.
 *
 * The values of a tag reach this class through a function which answers a name with the value
 * the tag has for it, or with the default: static fn (string $name, $default). A quoted value
 * may hold any character, so every value which reaches the page is a number, one of a few words
 * or escaped.
 */
final class TagRenderer
{
    private Main $config;

    /** @var \Closure(string, array<string, mixed>, array<string, mixed>): string */
    private \Closure $renderLayout;

    /** Whether the text being rendered still has its eager tag to give. */
    private bool $eagerTagLeft = true;

    /**
     * @param Main     $config       the configuration of the page; a tag changes it for the time
     *                               it is rendered
     * @param \Closure $renderLayout renders a layout of the tags - event, image or locked - and
     *                               returns its HTML: fn (string $layout, array $properties, array
     *                               $variables). The properties are those of the view context the
     *                               layout runs in (mode, attr, entries ...), the variables those
     *                               of the layout ($folder, $files, $file)
     */
    public function __construct(Main $config, \Closure $renderLayout)
    {
        $this->config = $config;
        $this->renderLayout = $renderLayout;
    }

    /**
     * A new text begins: an article, or one of its texts (intro and full text are shown one at
     * a time). Its first tag which shows images may load its first row eagerly again.
     */
    public function startText(): void
    {
        $this->eagerTagLeft = true;
    }

    /**
     * Renders the tags of a text which are written as {eventgallery ...} and
     * {eventgallery-image ...}, and puts what they render into their place.
     */
    public function replaceIn(string $text): string
    {
        $this->startText();

        foreach (ContentTagParser::findTags($text, ContentTagParser::EVENT_TAG) as $tag) {
            $result = $this->event(self::valuesOf($tag));
            if ($result !== null) {
                $text = self::replaceTag($text, $tag, $result->html, $result->block);
            }
        }

        foreach (ContentTagParser::findTags($text, ContentTagParser::IMAGE_TAG) as $tag) {
            $result = $this->image(self::valuesOf($tag));
            if ($result !== null) {
                $text = self::replaceTag($text, $tag, $result->html, $result->block);
            }
        }

        return $text;
    }

    /**
     * One event tag. Its values: event, mode, thumb_width, image_ratio, row_height,
     * first_image_rows, attr, type, offset, max_images, linkmode, use_slider, slider_autoplay,
     * slider_rows, use_cart.
     *
     * @param callable $value fn (string $name, $default): the value of the tag, or the default
     *
     * @return TagResult|null null for a tag which names no event: it is no tag of ours to render
     */
    public function event(callable $value): ?TagResult
    {
        $foldername = $value('event', null);

        if ($foldername == null) {
            return null;
        }

        $config = $this->config;
        $backupConfig = new Registry($config->getConfiguration()->toString());

        try {
            $result = "";

            // maximum number of images, 0 for all
            $max_images = max(0, (int)$value('max_images', 5));

            // get the offset for the images
            $offset = max(0, (int)$value('offset', 0));

            // the attribute like description or text.
            $attr = $value('attr', 'images');

            // the type of the text like full or intro.
            $type = $value('type', null);

            $mode = $this->configure($value);

            /**
             * @var FolderFactory $folderFactory
             * @var Folder $folder
             */
            $folderFactory = FolderFactory::getInstance();
            $folder = $folderFactory->getFolder($foldername);
            // the same for every visitor, so the caches of the platform may keep the page
            // (ImageAccess::canShowInArticle())
            $shown = isset($folder) ? ImageAccess::getInstance()->withConfig($config)->canShowInArticle($folder) : null;
            $locked = false;

            if ($shown !== null && self::isProtected($shown)) {
                // a protected event never shows its images in an article, not even to a visitor
                // who unlocked it or is in its groups: the locked placeholder with a link to the
                // page of the event, where the visitor enters the password or signs in, in place
                // of the images in every mode; a hidden tag shows nothing anyway, and the title
                // and the texts are left out
                if ($attr == 'images' && $mode != 'hidden') {
                    $result = $this->lockedPlaceholder($folder);
                    $locked = true;
                }
            } elseif ($shown !== null && $shown->allowed) {
                if ($config->getEventsList()->doShuffleImages() || $folder->doShuffleImages()) {
                    $files = $folder->getFiles($offset, 0, 0, $config->getEventsList()->getSortFilesByColumn(), $config->getEventsList()->getSortFilesByDirection());
                    shuffle($files);
                    $files = array_slice($files, 0, $max_images);
                } else {
                    $files = $folder->getFiles($offset, $max_images, 0, $config->getEventsList()->getSortFilesByColumn(), $config->getEventsList()->getSortFilesByDirection());
                }

                if ($attr == 'images') {
                    $result = $this->images($mode, $files, $folder);
                }

                if ($attr == 'displayname' || /* Legacy code for renaming descr. to displayname*/ $attr == 'description') {
                    $result = $folder->getDisplayName();
                }

                if ($attr == 'text') {
                    if ($type=="intro") {
                        $result = $folder->getIntroText();
                    } else {
                        $result = $folder->getText();
                    }
                }
            }

            $result = (string)$result;

            // the images of an event are a block, and so is a text which holds paragraphs; a tag
            // which renders nothing leaves no empty paragraph; the locked placeholder is a link,
            // which stays in the paragraph of the tag
            $block = $result === '' || ($attr == 'images' && !$locked)
                || ($attr == 'text' && preg_match('~<(?:p|div|ul|ol|h[1-6]|table|figure|blockquote)[\s>]~i', $result));

            return new TagResult($result, (bool)$block);
        } finally {
            // the next tag, and the rest of the page, start from the configuration of the page
            $config->setConfiguration($backupConfig);
        }
    }

    /**
     * The latest images of the events everybody may see, as FolderList::latestImages() selects
     * them - no access rule of its own -, in a mode of an event tag. Its values: max_images,
     * sort_images_by (one of FolderList::imageOrders(), newest first when left out), catid,
     * recursive, tags (ids of tags, separated by commas), and the values of an event tag which
     * say how the images are shown (mode, thumb_width, image_ratio, row_height,
     * first_image_rows, linkmode, use_slider, slider_autoplay, slider_rows, use_cart). The
     * layout `event` gets no single event: each image links and joins the lightbox of its own
     * event.
     *
     * @param callable $value fn (string $name, $default): the value of the tag, or the default
     */
    public function latest(callable $value): TagResult
    {
        $config = $this->config;
        $backupConfig = new Registry($config->getConfiguration()->toString());

        try {
            $mode = $this->configure($value);

            $catid = (int) $value('catid', 0);
            $tags = trim((string) $value('tags', ''));
            // the loop of latestImages() looks at the limit after it took an image: 0 would be one
            $files = (new FolderList())->latestImages(
                max(1, (int) $value('max_images', 5)),
                $tags === '' ? [] : array_map('intval', explode(',', $tags)),
                (string) $value('sort_images_by', 'date_desc'),
                $catid > 0 ? $catid : null,
                (bool) $value('recursive', false)
            );

            return new TagResult($files === [] ? '' : (string) $this->images($mode, $files, null), true);
        } finally {
            $config->setConfiguration($backupConfig);
        }
    }

    /**
     * Writes the values of a tag which shows images into the configuration of the page, for
     * the time the tag is rendered, and answers its mode.
     */
    private function configure(callable $value): string
    {
        $config = $this->config;

        $config->set('thumb_width', self::width($value('thumb_width', 50)));
        $config->set('image_ratio', self::ratio($value('image_ratio', '1:1')));

        // the image list: the height of a row (none: the options of the site) and the rows of
        // the first image, 1 unless the tag says otherwise, as in the modules
        $rowHeight = (int)$value('row_height', 0);
        if ($rowHeight > 0) {
            $config->set('event_image_list_thumbnail_height', min($rowHeight, 1000));
        }
        $config->set('event_image_list_thumbnail_first_item_height', min(max((int)$value('first_image_rows', 1), 1), 10));

        // the mode like link, lightbox
        $mode = (string) $value('mode', 'link');

        $config->set('use_slider', $value('use_slider', '0'));
        $config->set('slider_autoplay', (int)$value('slider_autoplay', '0'));
        $config->set('slider_rows', $value('slider_rows', '1'));
        $config->set('event_thumb_link_mode', $value('linkmode', 'lightbox'));
        if ($mode == 'link') {
            $config->set('event_thumb_link_mode', $mode);
        }

        if ($config->getCart()->doUseCart()) {
            $config->set('use_cart', $value('use_cart', '0'));
        }

        return $mode;
    }

    /**
     * The layout `event` with the images of a tag.
     *
     * Only the first tag of an article which shows images loads its first row eagerly, its
     * first image with a high fetch priority: it is the one which may stand in the first
     * screen. Every other tag loads lazily (the maintainer's answer 61; until then every tag
     * was a page of its own, and the start page of the test site asked for 20 eager images
     * below the first screen). A hidden tag shows nothing and keeps it. A slider (the simple
     * thumbnails, the grid and the squares with use_slider) is that first tag but loads
     * nothing eagerly: it asks for its slides when it comes near the window (SliderStarter.js,
     * loadSlidesWhenNear()); until the review of #1894 its six eager images and their clones
     * were asked for with a high priority wherever the slider stood.
     *
     * @param File[]      $files
     * @param Folder|null $folder the event of the tag; null for the images of several events
     */
    private function images(string $mode, array $files, ?Folder $folder): string
    {
        $eager = 0;
        if ($this->eagerTagLeft && $mode != 'hidden' && count($files) > 0) {
            $slides = $this->config->getSlider()->isSliderEnabled() && !in_array($mode, ['imagelist', 'tiles'], true);
            $eager = $slides ? 0 : ThumbnailOptions::EAGER;
            $this->eagerTagLeft = false;
        }

        return ($this->renderLayout)('event', ['mode' => $mode, 'attr' => 'images', 'entries' => $files, 'eagerThumbnails' => $eager],
            ['folder' => $folder, 'files' => $files]);
    }

    /**
     * One image tag. Its values: event, file, thumb_width, attr, crop, cssclass, mode, use_cart.
     *
     * @param callable $value fn (string $name, $default): the value of the tag, or the default
     *
     * @return TagResult|null null for a tag which names no event or no file
     */
    public function image(callable $value): ?TagResult
    {
        $foldername = $value('event', null);
        $filename = $value('file', null);

        if ($foldername == null || $filename == null) {
            return null;
        }

        $config = $this->config;
        $backupConfig = new Registry($config->getConfiguration()->toString());

        try {
            $config->set('thumb_width', self::width($value('thumb_width', 50)));

            // what the tag shows: image, figure, title, caption or id; the image without one, as the
            // dialog of the editor buttons starts (until 7.0 "images", which no branch rendered)
            $attr = $value('attr', 'image');

            $doCrop = $value('crop', 'false') == 'true';

            // the layout writes the classes into class attributes as they are
            $cssClass = htmlspecialchars((string)$value('cssclass', ''), ENT_QUOTES, 'UTF-8');

            // the mode like link, lightbox
            $mode = $value('mode', 'link');

            if ($config->getCart()->doUseCart()) {
                $config->set('use_cart', $value('use_cart', '0'));
            }

            /**
             * @var FileFactory $fileFactory
             */
            $fileFactory = FileFactory::getInstance();

            try {
                $file = $fileFactory->getFile($foldername, $filename);
            } catch (\InvalidArgumentException $e) {
                $file = null;
            }

            $result = "";
            $locked = false;

            if ($file !== null) {
                $folder = $file->getFolder();
                // the same for every visitor, so the caches of the platform may keep the page
                // (ImageAccess::canShowInArticle())
                $shown = isset($folder) ? ImageAccess::getInstance()->withConfig($config)->canShowInArticle($file) : null;

                if ($shown !== null && self::isProtected($shown)) {
                    // the image of a protected event: the locked placeholder with a link to the
                    // page of the event in every mode, also for a visitor who unlocked it or is in
                    // its groups; its title, caption and ID are left out
                    if ($attr == 'image' || $attr == 'figure') {
                        $result = $this->lockedPlaceholder($folder);
                        $locked = true;
                    }
                } elseif ($shown !== null && $shown->allowed) {

                    if ($attr == 'image' || $attr == 'figure') {
                        $files = [$file];
                        $result = ($this->renderLayout)('image', ['mode' => $mode, 'attr' => $attr, 'doCrop' => $doCrop, 'cssClass' => $cssClass, 'entries' => $files],
                            ['folder' => $folder, 'files' => $files, 'file' => $file]);
                    }

                    if ($attr == 'title') {
                        $result = $file->getFileTitle();
                    }

                    if ($attr == 'caption') {
                        $result = $file->getFileCaption();
                    }

                    if ($attr == 'id') {
                        $result = (string)$file->getId();
                    }
                }
            }

            $result = (string)$result;

            // a figure is a block, the image and the locked placeholder a line of text; a tag
            // which renders nothing leaves no empty paragraph
            return new TagResult($result, $result === '' || ($attr == 'figure' && !$locked));
        } finally {
            $config->setConfiguration($backupConfig);
        }
    }

    /**
     * The text of an article as a search index takes it: every content tag takes the words it
     * shows every visitor - the title or the text of an event, the title, the caption or the ID
     * of an image - when the tag may show them (ImageAccess::canShowInArticle(): everybody may
     * see the event, what a sitemap lists, and the image is published), and nothing else:
     * images, galleries and the locked placeholder have no words, and the index must not hold
     * the words of an event a visitor may not see.
     */
    public static function wordsForTheSearchIndex(string $text): string
    {
        $access = ImageAccess::getInstance();
        $public = static fn($subject): bool => ($subject instanceof Folder || $subject instanceof File) && $access->canShowInArticle($subject)->allowed;

        foreach (ContentTagParser::findTags($text, ContentTagParser::EVENT_TAG) as $tag) {
            $values = html_entity_decode($tag, ENT_QUOTES, 'UTF-8');
            $words = '';
            $folder = self::folderOf((string) ContentTagParser::getParameterValue($values, 'event', ''));
            if ($public($folder)) {
                $attr = ContentTagParser::getParameterValue($values, 'attr', 'images');
                if ($attr == 'displayname' || $attr == 'description') {
                    $words = (string) $folder->getDisplayName();
                } elseif ($attr == 'text') {
                    $words = (string) (ContentTagParser::getParameterValue($values, 'type', null) == 'intro' ? $folder->getIntroText() : $folder->getText());
                }
            }
            $text = str_replace($tag, $words, $text);
        }

        foreach (ContentTagParser::findTags($text, ContentTagParser::IMAGE_TAG) as $tag) {
            $values = html_entity_decode($tag, ENT_QUOTES, 'UTF-8');
            $words = '';
            try {
                $file = FileFactory::getInstance()->getFile(
                    (string) ContentTagParser::getParameterValue($values, 'event', ''),
                    (string) ContentTagParser::getParameterValue($values, 'file', '')
                );
            } catch (\Throwable $e) {
                $file = null;
            }
            if ($public($file)) {
                $attr = ContentTagParser::getParameterValue($values, 'attr', 'image');
                if ($attr == 'title') {
                    $words = (string) $file->getFileTitle();
                } elseif ($attr == 'caption') {
                    $words = (string) $file->getFileCaption();
                } elseif ($attr == 'id') {
                    $words = (string) $file->getId();
                }
            }
            $text = str_replace($tag, $words, $text);
        }

        return $text;
    }

    /**
     * The values of a tag as it stands in the HTML of a text: the editor may have written its
     * quotes and ampersands as entities.
     *
     * @return \Closure(string, mixed): mixed
     */
    private static function valuesOf(string $tag): \Closure
    {
        $decoded = html_entity_decode($tag, ENT_QUOTES, 'UTF-8');

        return static fn (string $name, $default) => ContentTagParser::getParameterValue($decoded, $name, $default);
    }

    /**
     * Puts what a tag renders in place of the tag. The editor writes a tag into a paragraph of its
     * own; a block - the images of an event, its text, a figure - inside a <p> made the browser
     * close the paragraph before it and leave an empty one after it, 16 px of margin each. So a
     * block, or nothing, takes the place of the whole paragraph when the tag is all the paragraph
     * holds (white space and non-breaking spaces aside); a tag in a line of text is replaced on its
     * own, as before.
     *
     * @param string $text the HTML of the article
     * @param string $tag the tag as the parser found it in the HTML
     * @param string $result what the tag renders
     * @param bool $block whether the result is a block (or nothing)
     */
    private static function replaceTag(string $text, string $tag, string $result, bool $block): string
    {
        if ($block) {
            $space = '(?:\s|&nbsp;|&#160;|&#xa0;|\x{00A0})*';
            $replaced = preg_replace_callback(
                '~<p(?:\s[^>]*)?>' . $space . preg_quote($tag, '~') . $space . '</p>~iu',
                static fn() => $result,
                $text
            );
            // a text which is no valid UTF-8 is left to the replacement of the tag alone
            if ($replaced !== null) {
                $text = $replaced;
            }
        }

        return str_replace($tag, $result, $text);
    }

    /**
     * The event of a folder name, null for none.
     */
    private static function folderOf(string $folderName): ?Folder
    {
        if ($folderName === '') {
            return null;
        }
        try {
            $folder = FolderFactory::getInstance()->getFolder($folderName);
        } catch (\Throwable $e) {
            return null;
        }

        return $folder instanceof Folder ? $folder : null;
    }

    /**
     * Whether a refusal of ImageAccess::canShowInArticle() is for a published event which is
     * protected - by a password or for some user groups -, whose tags print the locked
     * placeholder; an unpublished event or image prints nothing.
     */
    private static function isProtected(Decision $shown): bool
    {
        return $shown->because(Reason::LOCKED) || $shown->because(Reason::NOT_VISIBLE);
    }

    /**
     * The locked placeholder of a protected event (the layout "locked"): the lock and a link to
     * the page of the event, the same for every visitor.
     */
    private function lockedPlaceholder(Folder $folder): string
    {
        return trim(($this->renderLayout)('locked', [], ['folder' => $folder]));
    }

    /**
     * The width of a thumbnail in pixels: the number a tag names, 50 for anything else.
     */
    private static function width($value): int
    {
        return (int)$value > 0 ? (int)$value : 50;
    }

    /**
     * The aspect ratio of the simple thumbnails of an event tag, as width:height - 1:1, 4:3, 3:2 or
     * any other pair of numbers -, or none: the images keep their own aspect ratio. 1:1 for anything
     * else, as for a tag without a ratio.
     */
    private static function ratio($value): string
    {
        $value = (string)$value;

        return $value === 'none' || preg_match('/^\d+(?:\.\d+)?:\d+(?:\.\d+)?$/', $value) ? $value : '1:1';
    }
}
