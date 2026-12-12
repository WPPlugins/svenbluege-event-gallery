<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\File;
use DateTime;
use Svenbluege\Component\Eventgallery\Administrator\Table\FileTable;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Data\Exif;
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeSetFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\LightboxCaption;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\SizeCalculator;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\SizeSet;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ThumbnailOptions;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeSet;
use Svenbluege\Component\Eventgallery\Site\Library\Interface\Image;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\FolderManager;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\OrderManager;
use Svenbluege\Component\Eventgallery\Site\Library\View\Attributes;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;

defined('ABSPATH') || exit;


abstract class File implements Image
{
    const TYPE_VIDEO = 'video';
    const TYPE_IMAGE = 'image';
    /**
     * @var \Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main
     */
    protected $config;

    /**
     * @var Exif
     */
    protected $exif;

    /**
     * @var string
     */
    protected $_filename = NULL;

    /**
     * @var string
     */
    protected $_foldername = NULL;

    /**
     * @var FileTable
     */
    protected $_file = NULL;

    /**
     * @var Folder
     */
    protected $_folder = NULL;

    protected $_ls_caption = NULL;

    protected $_ls_title = NULL;

    /**
     * @var ImageTypeSet|null the own format set, once getImageTypeSet() resolved it
     */
    protected $_imagetypeset = NULL;

    /** @var bool whether getImageTypeSet() resolved the own format set; null is an answer too */
    protected $_imagetypesetResolved = false;

    /** @var mixed the id of the own format set the row names, kept from the construction */
    protected $_imagetypesetid = NULL;

    protected $sizeCalculator = NULL;

    protected $_doLazyLoading = true;

    /**
     * creates the lineitem object. $dblineitem is the database object of this line item
     *
     * @param $object object
     */
    function __construct($object)
    {

        if (!is_object($object)) {
            throw new \InvalidArgumentException("Can't create File Object without a valid data object.");
        }

        $this->_file = $object;
        $this->_foldername = $object->folder;
        $this->_filename = $object->file;
        $this->_imagetypesetid = $object->imagetypesetid ?? null;

        $this->exif = new Exif($this->_file->exif);

        /**
         * @var FolderFactory $folderFactory
         */
        $folderFactory = FolderFactory::getInstance();

        $this->_folder = $folderFactory->getFolder($object->folder);

        $this->_ls_title = new Localizablestring($this->_file->title);
        $this->_ls_caption = new Localizablestring($this->_file->caption);

        // the own format set is resolved when it is asked for: a thumbnail needs no formats

        $this->config = \Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main::getInstance();
        $this->_doLazyLoading = $this->config->getImage()->doUseLazyLoadingForImages();

        if ($this->getWidth() && $this->getHeight()) {
            $this->sizeCalculator = new SizeCalculator($this->getWidth(), $this->getHeight(), COM_EVENTGALLERY_IMAGE_ORIGINAL_MAX_WIDTH, false);
        } else {
            $this->sizeCalculator = new SizeCalculator(1,1,1,false);
        }

    }

    /**
     * @return string
     */
    public function getFileName()
    {
        return $this->_filename;
    }

    /**
     * @return string
     */
    public function getFolderName() {
        return $this->_foldername;
    }

    /**
     * @return Folder
     */
    public function getFolder() {
        return $this->_folder;
    }

    /**
     * @return bool
     */
    public function isPublished()
    {
        return $this->getFolder()->isPublished() == 1 && $this->_file->published == 1;
    }

    /**
     * checks if the image has a title to show.
     * @param $showImageID
     * @param $showExif
     * @param $showImageTitle
     * @param $showImageCaption
     * @return bool
     */
    public function hasTitle($showImageID, $showExif, $showImageTitle, $showImageCaption)
    {
        if (!empty($this->getTitle($showImageID, $showExif, $showImageTitle, $showImageCaption))) {
            return true;
        }

        return false;
    }

    /**
     * returns the title of an image.
     * @param bool $showImageID
     * @param bool $showExif
     * @param $showImageTitle
     * @param $showImageCaption
     * @return string
     */
    public function getTitle($showImageID, $showExif, $showImageTitle, $showImageCaption)
    {
        return $this->getLightBoxTitle($showImageID, $showExif, $showImageTitle, $showImageCaption);
    }

    public function getHeight() {
        return $this->_file->height;
    }

    public function getWidth() {
        return $this->_file->width;
    }

    public function getLongestSide() {
        return max($this->getWidth(), $this->getHeight());
    }

    /**
     * The proportions of the image, width divided by height: what the rows of the image lists
     * read as --eg-ratio to give every tile its share of a row before the image arrives
     * (imagelist.less). 1.5 for an image whose size is unknown.
     *
     * @return float
     */
    public function getAspectRatio(): float {
        $width = (int) $this->getWidth();
        $height = (int) $this->getHeight();

        return $width > 0 && $height > 0 ? $width / $height : 1.5;
    }
    /**
     * @return int
     */
    public function getLightboxImageWidth() {
        $width = $this->sizeCalculator->getWidth();
        if ($this->getWidth() < $width) {
            return $this->getWidth();
        }
        return $width;
    }

    /**
     * @return int
     */
    public function  getLightboxImageHeight() {
        // just in case I'll forget: use the same logic for the height as for the width to avoid any issues.
        $width = $this->sizeCalculator->getWidth();
        if ($this->getWidth() < $width) {
            return $this->getHeight();
        }
        return $this->sizeCalculator->getHeight();
    }

    /**
     * Returns the width of the image getSharingImageUrl() delivers: the large image, whatever
     * the download options say, because a crawler never gets the original - for a video the
     * still in that size, which a local or an S3 video has in the size of the video up to it.
     *
     * @return int
     */
    public function getSharingImageWidth() {
        return (int) $this->getLightboxImageWidth();
    }

    /**
     * Returns the height of the image getSharingImageUrl() delivers.
     *
     * @return int
     */
    public function getSharingImageHeight() {
        return (int) $this->getLightboxImageHeight();
    }

    /**
     * The download route of this image: the large image or, when the options allow it for the
     * visitor, the original, decided by the action image of Download\DownloadApi. Every storage hands its
     * images out through this route, so the decision, the attachment header and the download log
     * are in one place; the route fetches an image of Flickr or Google Photos itself.
     *
     * The address comes escaped for an HTML attribute (& as &amp;), as it always did, so a
     * template prints it as it is; with $xhtml false it is the plain address, for a place which
     * escapes or encodes it itself - the share dialog prints it through esc().
     *
     * @param bool $forceOriginalFile unused since 7.0.0: a purchase of a Flickr image fetches
     *                                its original through FlickrFileSource::fetchOriginal(). It
     *                                stays because $xhtml follows it, which the share dialog and
     *                                template overrides pass by position.
     * @param bool $xhtml escaped for an HTML attribute (the default) or the plain address
     * @return string
     */
    public function getOriginalImageUrl($forceOriginalFile = false, bool $xhtml = true) {
        return $this->downloadRoute(false, $xhtml);
    }

    /**
     * The download route with is_for_sharing=true: the large image, shown rather than saved,
     * for og:image and the other addresses a crawler loads. Escaped for an HTML attribute like
     * getOriginalImageUrl(), or the plain address with $xhtml false: og:image (the document
     * escapes its meta data) and the media of Pinterest (an encoded parameter) take that one.
     *
     * @param bool $xhtml escaped for an HTML attribute (the default) or the plain address
     * @return string
     */
    public function getSharingImageUrl(bool $xhtml = true) {
        return $this->downloadRoute(true, $xhtml);
    }

    /**
     * @param bool $forSharing
     * @param bool $xhtml
     * @return string
     */
    private function downloadRoute($forSharing, bool $xhtml = true) {
        return $this->siteRoute(Route::createDownloadRoute($this->getFolderName(), $this->getFileName(), (bool) $forSharing), $xhtml);
    }

    /**
     * The route through which the site hands out a video of an event which is not public
     * (DownloadController::video()): LocalFile and S3File link it instead of the file. It is
     * the plain address, like the address of the file which getVideoUrl() gives for a public
     * event: the lightbox anchor and the player of the single image page escape it where they
     * print it, and so does the file list of the backend for its lightbox. An escaped route
     * (&amp;) was escaped there once more, and on a site without search engine friendly URLs,
     * and in the backend, the link of the video lost its parameters.
     *
     * @return string
     */
    protected function getVideoRoute() {
        return $this->siteRoute(Route::createDownloadRoute($this->getFolderName(), $this->getFileName(), false, 'video'), false);
    }

    /**
     * @param string $address an address of the component
     * @param bool $xhtml escaped for an HTML attribute (& as &amp;) or the plain address
     * @return string an absolute URL of the site, also when it is built in the backend; '' for
     *                an address the platform has no page for
     */
    private function siteRoute($address, bool $xhtml = true) {
        $urlBuilder = Container::urlBuilder();
        $built = $urlBuilder->url($address, $xhtml);
        if ($built === '' || preg_match('~^https?://~i', $built) === 1) {
            // An address the platform cannot build stays none, and one which is a full URL
            // already stays as it is: the router of Joomla answers with a path below the base of
            // the site, which is made absolute here; a platform whose URL builder writes full
            // URLs (the WordPress plugin) has nothing to add. Until 2026-10-12 both were cut
            // like a path: '' became the address of the site, a full URL lost its beginning.
            return $built;
        }
        $url = $urlBuilder->base() . substr($built, strlen($urlBuilder->base(true)) + 1);

        return str_replace('/administrator/', '/', $url);
    }

    /**
     * The words about an image as the options show them, in blocks: the title and the caption
     * of the image, its EXIF data as a description list (a term for every value, which a
     * screen reader reads and the stylesheet hides, the values in one line), and its file name:
     *
     *   <div class="img-caption img-caption-part1">Title</div>
     *   <div class="img-caption img-caption-part2">Caption</div>
     *   <dl class="img-exif"><div class="img-exif__item"><dt class="eg-sr-only">Camera</dt><dd>Canon EOS R5</dd></div>...</dl>
     *   <div class="img-id">Image ID: file.jpg</div>
     *
     * The lightbox shows it as the caption of the image, the single image page as the caption
     * of its figure, the mini page above its image, the ajax layout below its stage. Until
     * 7.0.0 the parts were spans with a side padding, and the EXIF data one line of text, which
     * wrapped with a hanging indent on a phone (SI-8).
     *
     * The string is markup, and who takes it reads it as markup: the lightbox and the inline
     * viewer of the ajax layout write it into the page as it is (innerHTML), whatever the
     * template did to carry it there in an attribute. So every part is made safe here, by what
     * it is (concepts/output-contract.md, "A string of markup a class builds"):
     *
     * - the title and the caption are texts of an editor, which may hold markup: through
     *   richText() of the text filter port, which is what richText() of the view context is in
     *   a template - as stored on Joomla, through the filter of a post on WordPress;
     * - the name of an EXIF value (a translation), the value (what a camera wrote) and the
     *   line with the file name (a translation and a name which comes from a directory or a
     *   bucket) are texts: escaped like text() of the view context escapes them. Until 7.0.0
     *   the file name and the translations stood here as they came (#2000).
     *
     * The card of the single image page (snippets/singleimage/description) prints the same
     * parts through the contexts of a template and is held equal to this string, for every
     * value (OutputContractPagesTest, OutputContractRenderersTest).
     *
     * @param bool $showImageID
     * @param bool $showExif
     * @param $showImageTitle
     * @param $showImageCaption
     * @return string
     */
    public function getLightBoxTitle($showImageID, $showExif, $showImageTitle, $showImageCaption)
    {
        $lightBoxTitle = "";

        $fileTitle = $this->getFileTitle();

        if ($showImageTitle && !empty($fileTitle)) {
            $lightBoxTitle .= '<div class="img-caption img-caption-part1">' . Container::textFilter()->richText((string) $fileTitle) . '</div>';
        }

        $fileCaption = $this->getFileCaption();

        if ($showImageCaption && !empty($fileCaption)) {
            $lightBoxTitle .= '<div class="img-caption img-caption-part2">' . Container::textFilter()->richText((string) $fileCaption) . '</div>';
        }

        if ($showExif) {
            $items = $this->getExifItems();
            if ($items !== []) {
                $translator = Container::translator();
                $lightBoxTitle .= '<dl class="img-exif">';
                foreach ($items as $key => $value) {
                    $lightBoxTitle .= '<div class="img-exif__item"><dt class="eg-sr-only">' . Attributes::escape($translator->t($key)) . '</dt><dd>'
                        . Attributes::escape($value) . '</dd></div>';
                }
                $lightBoxTitle .= '</dl>';
            }
        }

        if ($showImageID) {
            $lightBoxTitle .= '<div class="img-id">' . Attributes::escape(Container::translator()->t('COM_EVENTGALLERY_IMAGE_ID') . ' ' . $this->getFileName()) . '</div>';
        }

        return $lightBoxTitle;
    }

    /**
     * The EXIF data of the image which the site shows, each with the language key of its
     * name, in the order the lightbox prints them: the camera, the focal length (with the
     * 35 mm equivalent), the aperture, the exposure time and the ISO speed.
     *
     * @return array<string, string> language key => value, only what the image has
     */
    public function getExifItems(): array
    {
        $exif = $this->getExif();
        if ($exif === null) {
            return [];
        }

        $focalLength = '';
        if (!empty($exif->focallength)) {
            $focalLength .= $exif->focallength . 'mm';
        }
        if (!empty($exif->focallength35mm)) {
            $focalLength .= ($focalLength !== '' ? ' ' : '') . '(' . $exif->focallength35mm . 'mm)';
        }

        $items = [
            'COM_EVENTGALLERY_EXIF_CAMERA' => (string) ($exif->model ?? ''),
            'COM_EVENTGALLERY_EXIF_FOCAL_LENGTH' => $focalLength,
            'COM_EVENTGALLERY_EXIF_APERTURE' => !empty($exif->fstop) ? 'f/' . $exif->fstop : '',
            'COM_EVENTGALLERY_EXIF_EXPOSURE' => (string) ($exif->exposuretime ?? ''),
            'COM_EVENTGALLERY_EXIF_ISO' => !empty($exif->iso) ? 'ISO ' . $exif->iso : '',
        ];

        return array_filter($items, static fn ($value) => trim($value) !== '');
    }

    /**
     * The <img> of a thumbnail, rendered by the server: the thumbnail ladder of the image in
     * srcset, so the browser picks the file for the width it draws the image in and for the
     * pixel density of the screen; width and height with the real proportions, so the box of
     * the image is right before the file arrives; loading="lazy" for every image but the first
     * row of a page, which loads eagerly, its first image with a high fetch priority (the image
     * the browser paints as the largest content); decoding="async"; the alt text of getAltText(). Until
     * 7.0.0 the tag was a placeholder with a blank srcset which a layout script sized and
     * filled: without a script no image showed, the page jumped once the script had run, and
     * the script picked the file for the box in CSS pixels, too small for every phone and
     * every Retina screen (concepts/frontend-design.md, "Images").
     *
     * @param array $options
     *   sizes     string    the sizes attribute of an image in a fluid box (a list layout);
     *                       "auto" first lets a browser which knows it take the width it draws
     *                       a lazy image in (ThumbnailOptions::SIZES_*); an image which loads
     *                       at once gets the list without it
     *   box       int|int[] the width, or the width and the height, of a fixed box in CSS
     *                       pixels (a module, the plugin, the cart): the tag carries the size of
     *                       the box and asks for the width which fills it
     *   crop      bool      with a box: the image is cropped to the box (object-fit: cover),
     *                       so a landscape image asks for the width which fills the height
     *   fluid     bool      with a box: the stylesheet caps the box at the column, so the tag
     *                       asks for at most the width of the screen
     *   class     string    further classes of the img
     *   loading   string    "lazy" (the default, when the option "Use Lazy Loading" is on) or
     *                       "eager" for the first row of a page
     *   priority  bool      true for the one image of a page the browser paints as the largest
     *                       content (the first of a list, the image of the single image page):
     *                       fetchpriority="high"
     *   position  int|null  the place of the image in its event, for the alt text
     *   count     int|null  the number of images of the event, for the alt text
     *   alt       string    an alt text the layout gives instead of getAltText(): "" for a
     *                       picture whose link is named by the words beside it (the tile of a
     *                       subcategory)
     * @return string
     */
    public function getThumbnailTag(array $options = []): string {
        return '<img' . Attributes::render($this->getThumbnailAttributes($options)) . '>';
    }

    /**
     * The attributes of the <img> of a thumbnail, name => value in the order they are printed,
     * the alt text last: what getThumbnailTag() returns as a tag, and what a template prints
     * with $this->showThumbnail() (concepts/output-contract.md) - both from this one list, so
     * they print the same. An attribute without a value is left out; the alt text is always
     * there, also when it is empty.
     *
     * A value is plain and is escaped where it is printed, with two exceptions which come
     * escaped, as they always did, and which the printing leaves as they are: a class a
     * template escaped already (the classes of an image tag) and the alt text (getAltText()).
     *
     * @param array $options the options of getThumbnailTag()
     * @return array<string, string>
     */
    public function getThumbnailAttributes(array $options = []): array {
        $imageWidth = (int) $this->getLightboxImageWidth();
        $imageHeight = (int) $this->getLightboxImageHeight();
        $ratio = $imageWidth > 0 && $imageHeight > 0 ? $imageWidth / $imageHeight : 1;

        if (isset($options['box'])) {
            $box = $options['box'];
            $boxWidth = (int) (is_array($box) ? $box[0] : $box);
            $boxHeight = (int) (is_array($box) ? ($box[1] ?? $box[0]) : $box);
            if (!empty($options['crop'])) {
                // cropped to the box: a landscape image fills the height of the box, which
                // takes more width than the box has
                $width = $boxWidth;
                $height = $boxHeight;
                $needed = (int) ceil(max($boxWidth, $boxHeight * $ratio));
            } else {
                $width = $boxWidth;
                $height = (int) round($boxWidth / $ratio);
                $needed = $boxWidth;
            }
            // a box which the stylesheet caps at the column (fluid: the image of an image tag,
            // the simple thumbnails of an event tag) is never drawn wider than the screen; until
            // the review of #1894 a phone fetched the file for the box, an image tag of 1000 px
            // the 1600 px file for 358 px
            $sizes = !empty($options['fluid']) && $boxWidth > 0
                ? 'min(' . $needed . 'px, ' . (int) round(100 * $needed / $boxWidth) . 'vw)'
                : $needed . 'px';
        } else {
            $width = $imageWidth;
            $height = $imageHeight;
            $needed = 512;
            $sizes = (string) ($options['sizes'] ?? ThumbnailOptions::SIZES_GRID);
        }

        $ladder = $this->getThumbnailLadder();
        if (isset($options['box'])) {
            // a fixed box needs no file wider than three times its width (a screen of a pixel
            // ratio of 3): the ladder ends at the first such file. Until the review of #1894 the
            // 72 px thumbnail of the mini cart carried the whole ladder up to 1600 px, in the
            // cart answer of every line item.
            $cut = [];
            foreach ($ladder as $url => $ladderWidth) {
                $cut[$url] = $ladderWidth;
                if ($ladderWidth >= 3 * $needed) {
                    break;
                }
            }
            $ladder = $cut;
        }
        // the smallest thumbnail which fills the box, for a browser without srcset
        $src = $this->getThumbnailUrlFor($needed);

        $loading = (string) ($options['loading'] ?? 'lazy');
        $loadingAttribute = $loading === 'eager' ? 'eager' : ($this->_doLazyLoading ? 'lazy' : null);
        if ($loadingAttribute !== 'lazy') {
            // "auto" is for a lazy image only: Chromium takes an image which loads at once and
            // whose sizes start with "auto" as 100vw, whatever the list after it says, and
            // fetches the file for the width of the screen - for the first row of a page and
            // for every image with the option "Use Lazy Loading" off
            $sizes = (string) preg_replace('/^\s*auto\s*(,\s*|$)/i', '', $sizes);
        }
        // a cropped image is drawn in its box by the stylesheet (eg-img--crop: object-fit and the
        // proportions of the box; a box which is no square hands them over), not in the
        // proportions of its file, which a template's "img { height: auto }" would give it:
        // until 7.0.0 the square thumbnails of the event module were 50 x 20 px for a panorama
        $cropped = isset($options['box']) && !empty($options['crop']);
        $attributes = [
            'class' => trim('eg-img ' . ($cropped ? 'eg-img--crop ' : '') . (string) ($options['class'] ?? '')),
            'style' => $cropped && $width > 0 && $height > 0 && $width !== $height ? '--eg-box-ratio: ' . $width . ' / ' . $height : null,
            'src' => $src,
            'srcset' => $ladder !== [] ? self::srcSetOf($ladder) : null,
            'sizes' => $ladder !== [] ? $sizes : null,
            'width' => $width > 0 ? (string) $width : null,
            'height' => $height > 0 ? (string) $height : null,
            'loading' => $loadingAttribute,
            'fetchpriority' => !empty($options['priority']) ? 'high' : null,
            'decoding' => 'async',
        ];

        $attributes = array_filter($attributes, static fn ($value): bool => $value !== null && $value !== '');
        // the alt text is escaped by getAltText(), the one of the layout here
        $attributes['alt'] = isset($options['alt']) ? htmlspecialchars((string) $options['alt'], ENT_QUOTES, 'UTF-8') : $this->getAltText($options['position'] ?? null, $options['count'] ?? null);

        return $attributes;
    }

    /**
     * The address of the smallest thumbnail of the ladder which is at least the given width,
     * else of the largest one: the src of a thumbnail tag for a browser without srcset, and
     * the poster of a video on the single image page, which takes one address only. For a
     * Flickr file the ladder stops at b (1024 px), below the sizes Flickr's CDN refuses.
     *
     * @param int $width the width the image is drawn in, in device pixels
     * @return string
     */
    public function getThumbnailUrlFor(int $width): string {
        $src = null;
        foreach ($this->getThumbnailLadder() as $url => $ladderWidth) {
            $src = $url;
            if ($ladderWidth >= $width) {
                break;
            }
        }

        return $src ?? $this->getThumbUrl($width, $width);
    }

    /**
     * The older name of getThumbnailTag() for an image in a fixed box, kept for the snippet
     * overrides of 6.5.0 which call it. The alternate address and the display flags are
     * ignored since 7.0.0: the tag prints the thumbnail ladder of the image and names it by
     * its own words (getAltText()).
     *
     * @deprecated 7.0.0 use getThumbnailTag(); removed with 7.1.0
     * @return string
     */
    public function getThumbImgTag($width, $height, $cssClass = '', $crop = false, $alternateThumbUrl = null, $showImageTitle = true, $showImageCaption = true) {
        return $this->getThumbnailTag(['box' => [(int) $width, (int) $height], 'crop' => (bool) $crop, 'class' => (string) $cssClass]);
    }

    /**
     * The older name of getThumbnailTag() for an image in a fluid box, kept for the snippet
     * overrides of 6.5.0 which call it. The size, the data attributes and the display flags
     * are ignored since 7.0.0: the tag carries the proportions of the image, the browser
     * picks the file, and the image is named by its own words (getAltText()).
     *
     * @deprecated 7.0.0 use getThumbnailTag(); removed with 7.1.0
     * @return string
     */
    public function getLazyThumbImgTag($width, $height, $cssClass = '', $crop = false, $customDataAttributes = null, $showImageTitle = true, $showImageCaption = true) {
        return $this->getThumbnailTag(['class' => (string) $cssClass]);
    }

    /**
     * The attributes of the anchor which opens this file in the lightbox: what the slide
     * generator and the inline viewer read (href and type, the sizes the lightbox may pick,
     * the dimensions, the title, the gallery). Every thumbnail of the site prints them through
     * the snippet event/inc/lightbox_anchor; until 7.0.0 five templates listed them by hand.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main $config the configuration of the page
     * @param string|null $gid the gallery the lightbox walks through; null for an anchor the
     *                         lightbox does not bind to (the ajax layout, whose inline viewer
     *                         handles the click and opens the lightbox itself)
     * @return array<string, string> attribute => value, the values not escaped yet
     */
    public function getLightboxAttributes($config, $gid) {
        $event = $config->getEvent();

        $attributes = [];
        if ($this->isVideo()) {
            $attributes['href'] = $this->getVideoUrl();
            $attributes['data-type'] = self::TYPE_VIDEO;
        } else {
            $attributes['href'] = $this->getImageUrl(null, null, true);
            $attributes['data-type'] = self::TYPE_IMAGE;
        }
        $attributes['data-eg-srcset'] = $this->getImageSrcSet();
        $attributes['title'] = $this->getPlainTextTitle($event->doShowImageTitle(), $event->doShowImageCaption());
        $attributes['data-width'] = (string) $this->getLightboxImageWidth();
        $attributes['data-height'] = (string) $this->getLightboxImageHeight();
        $attributes['data-title'] = LightboxCaption::imageWords($this, $event);

        if ($gid !== null) {
            $attributes['data-pid'] = (string) $this->getId();
            $attributes['data-gid'] = $gid;
            $attributes['data-eg-lightbox'] = 'gallery';
        }

        return $attributes;
    }

    /**
     * What the cart scripts take as the id of this file: the query of the format dialog and
     * the add-to-cart request (data-id of the cart button and the tick control).
     *
     * @return string
     */
    public function getCartItemId() {
        return 'folder=' . urlencode($this->getFolderName()) . '&file=' . urlencode($this->getFileName());
    }

    /**
     * The thumbnail ladder of the image: the thumbnails of the size set which the image has,
     * up to the large image, each with the width the thumbnail really has - a thumbnail is
     * scaled by its longest side, so a portrait image is narrower than the size - and one
     * entry per distinct address, in ascending order. An image smaller than the large image
     * ends with the first size above its longest side, which is the image in its own size. The thumbnail tag prints it as srcset,
     * and for a local or an S3 image the lightbox picks from the same ladder; Flickr and
     * Google Photos have ladders of their own.
     *
     * @return array<string, int> address => width in pixels
     */
    public function getThumbnailLadder(): array {
        $sizeSet = new SizeSet();
        $longestSide = (int) $this->getLongestSide();
        $ratio = $this->getHeight() > 0 && $this->getWidth() < $this->getHeight() ? $this->getWidth() / $this->getHeight() : 1;
        $widthByUrl = [];

        foreach (array_unique($sizeSet->availableSizes) as $size) {
            if ($size > $longestSide) {
                // the first size above the longest side is the image in its own size: a thumbnail
                // is never enlarged (ImageProcessor::setTargetImageSize()). Until the run of
                // 2026-10-11 the ladder stopped below it: a logo of 335 x 60 px had 320 x 58 at
                // most, which a row of 985 px drew three times enlarged and a pixel off its
                // proportions, and an image of 1200 px never showed more than 1024
                if ($longestSide > 0) {
                    $widthByUrl[$this->getThumbUrl($size, 0)] = (int) $this->getWidth();
                }
                break;
            }
            // the last size which gives the same address names the width
            $widthByUrl[$this->getThumbUrl($size, 0)] = (int) round($size * $ratio);
        }
        asort($widthByUrl);

        return $widthByUrl;
    }

    /**
     * The srcset of a thumbnail: the thumbnail ladder as "address Nw, ..." (empty for an
     * image without a size).
     *
     * @return string
     */
    public function getThumbnailSrcSet(): string {
        return self::srcSetOf($this->getThumbnailLadder());
    }

    /**
     * The sizes the lightbox may pick from (data-eg-srcset): the thumbnail ladder, up to the
     * large image. Until 7.0.0 the list named sizes which no thumbnail has (2048, 3000, 4000)
     * and labelled the large image with them.
     *
     * @return string the srcset
     */
    public function getImageSrcSet() {
        return $this->getThumbnailSrcSet();
    }

    /**
     * @param array<string, int> $ladder address => width
     * @return string the srcset, one candidate per entry
     */
    protected static function srcSetOf(array $ladder): string {
        $sourceSet = [];
        foreach ($ladder as $url => $width) {
            $sourceSet[] = $url . ' ' . $width . 'w';
        }

        return join(', ', $sourceSet);
    }
    /**
     * The thumbnail of a line item in the cart page and the checkout, as a link which opens
     * the lightbox of the cart; the mini cart takes the same markup with its own width
     * (getMiniCartThumb()). Until 7.0.0 the two were copies which differed in the width.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem $lineitem
     * @param int $width the width of the box the thumbnail is drawn in, in CSS pixels
     * @param string $cssClass the classes of the link
     * @return string
     */
    public function getCartThumb($lineitem, $width = COM_EVENTGALLERY_IMAGE_THUMBNAIL_IN_CART_WIDTH, $cssClass = 'eg-tile__link item-image')
    {
        $formatName = $lineitem->getImageType() != null ? $lineitem->getImageType()->getDisplayName() : "n/a";

        return '<a class="' . $cssClass . '"
    						href="' . $this->getImageUrl(NULL, NULL, true) . '"
    						title="' . htmlentities($formatName, ENT_QUOTES, "UTF-8") . '"
    						data-title="' . LightboxCaption::text($formatName) . '"
    						data-pid="'.$this->getId().'" data-width="'.$this->getLightboxImageWidth().'" data-height="'.$this->getLightboxImageHeight().'"
    						data-gid="cart"
    						data-lineitem-id="' . $lineitem->getId() . '"
    						data-eg-lightbox="cart"> ' . $this->getThumbnailTag(['box' => (int) $width, 'crop' => true]) . '</a>';
    }

    /**
     * @param $lineitem AbstractImagelineitem
     */
    public function getMailThumbUrl($lineitem) {

        /**
         * @var $orderMgr OrderManager
         */
        $orderMgr = OrderManager::getInstance();
        $order = $orderMgr->getOrderById($lineitem->getLineItemContainerId());
        // not through the router of the pages, to avoid issues with protected frontend pages
        return Container::urlBuilder()->plainUrl(Route::createMailThumbRoute($order->getId(), $lineitem->getId(), $order->getToken()));
    }

    /**
     * @param $lineitem AbstractImagelineitem
     */
    public function getOrderThumb($lineitem) {
        return '<img' . Attributes::render($this->getOrderThumbAttributes($lineitem)) . '>';
    }

    /**
     * The attributes of the <img> of the order thumbnail, name => value in the order they are
     * printed: what getOrderThumb() returns as a tag and the snippet checkout/lineitems prints
     * with $this->showAttributes() - both from this one list.
     *
     * The mail thumbnail route hands out one size (COM_EVENTGALLERY_IMAGE_THUMBNAIL_IN_MAIL_WIDTH):
     * no ladder, but the proportions of the image and a lazy load like every thumbnail. The alt
     * text comes escaped (getAltText()) and the printing leaves it as it is.
     *
     * @param $lineitem AbstractImagelineitem
     * @return array<string, string|int>
     */
    public function getOrderThumbAttributes($lineitem): array {
        $width = (int) $this->getLightboxImageWidth();
        $height = (int) $this->getLightboxImageHeight();

        $attributes = ['class' => 'eg-img item-image', 'src' => $this->getMailThumbUrl($lineitem)];
        if ($width > 0 && $height > 0) {
            $attributes['width'] = $width;
            $attributes['height'] = $height;
        }
        if ($this->_doLazyLoading) {
            $attributes['loading'] = 'lazy';
        }
        $attributes['decoding'] = 'async';
        $attributes['alt'] = $this->getAltText();

        return $attributes;
    }



    /**
     * The thumbnail of a line item in the mini cart: the cart thumbnail in the width of the mini
     * cart.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem $lineitem
     * @return string
     */
    public function getMiniCartThumb($lineitem)
    {
        // the link of an eg-tile of the mini cart strip (components/minicart.less)
        return $this->getCartThumb($lineitem, COM_EVENTGALLERY_IMAGE_THUMBNAIL_IN_MINICART_WIDTH, 'eg-tile__link');
    }

    /**
     * returns the title of an image.
     */
    public function getPlainTextTitle($showImageTitle, $showImageCaption)
    {

        $title = $this->getFileTitle();
        if ($showImageTitle && !empty($title)) {
            return Container::textFilter()->withoutTags((string) $this->getFileTitle());
        }

        $caption = $this->getFileCaption();
        if ($showImageCaption && !empty($caption)) {
            return Container::textFilter()->withoutTags((string) $this->getFileCaption());
        }

        return "";
    }


    /**
     * counts a hit on this file.
     */
    public function countHit() {
        return;
    }

    /**
     * returns the number of hits for this file
     *
     * @return int
     */
    public function getHitCount() {
        if (isset($this->_file->hits)) {
            return $this->_file->hits;
        }
        return 0;
    }

    /**
     * The alt text of this image: its title, else its caption, else - when the caller says
     * which image of its event this is - "<event>: image N of M", else the name of the event,
     * so that the link around a thumbnail always has a name. The title and the caption count
     * whatever the display options say: they describe the image, the options decide what is
     * printed next to it. Until 7.0.0 the alt was the title with the event name appended, or
     * the event name alone when the option "Show image title" was off, so a screen reader
     * heard the event name once per thumbnail and could not tell the images apart.
     *
     * @param int|null $position the position of the image in its event, counted from 1
     * @param int|null $count the number of images of the event
     * @return string escaped for an attribute value
     */
    public function getAltText(?int $position = null, ?int $count = null): string {
        return htmlspecialchars($this->getAltPlainText($position, $count), ENT_QUOTES, 'UTF-8');
    }

    /**
     * The words of getAltText() as plain text, not escaped: the title of the document and the
     * Open Graph tags of the image, which Joomla escapes when it prints them.
     *
     * @param int|null $position the position of the image in its event, counted from 1
     * @param int|null $count the number of images of the event
     * @return string
     */
    public function getAltPlainText(?int $position = null, ?int $count = null): string {
        $filter = Container::textFilter();
        $text = trim($filter->withoutTags((string) $this->getFileTitle()));
        if ($text === '') {
            $text = trim($filter->withoutTags((string) $this->getFileCaption()));
        }
        if ($text === '' && $position !== null && $count !== null) {
            $text = Container::translator()->t('COM_EVENTGALLERY_IMAGE_ALT_POSITION', $filter->withoutTags((string) $this->getFolder()->getDisplayName()), $position, $count);
        }
        if ($text === '') {
            $text = trim($filter->withoutTags((string) $this->getFolder()->getDisplayName()));
        }

        return $text;
    }

    /**
     * The older name of getAltText(), kept for the snippet overrides of 6.5.0 which call it.
     * The two flags are ignored since 7.0.0: the title and the caption describe the image
     * whatever the display options say.
     *
     * @deprecated 7.0.0 use getAltText(); removed with 7.1.0
     * @return string
     */
    public function getAltContent($showImageTitle = true, $showImageCaption = true) {
        return $this->getAltText();
    }

    /**
     * Returns the title of the image
     *
     * @param string $languageTag
     * @return string
     */
    public function getFileTitle($languageTag = null) {
        if (null == $this->_ls_title) {
            return "";
        }
        return $this->_ls_title->get($languageTag);
    }

    /**
     * Return the raw title without any language decoding magic.
     *
     * @return string
     */
    public function getRawFileTitle() {
        return $this->_file->title;
    }

    /**
     * Returns the title of the image
     *
     * @param string $languageTag
     * @return string
     */
    public function getFileCaption($languageTag = null) {
        if ($this->_ls_caption == null) {
            return "";
        }
        return $this->_ls_caption->get($languageTag);
    }

    /**
     * Return the raw caption without any language decoding magic.
     *
     * @return string
     */
    public function getRawFileCaption() {
        return $this->_file->caption;
    }

    /**
     * The caption of the image as a list prints it beside the title: empty when it only repeats
     * the title - the same words once their tags, the spaces around them and the case are left
     * aside -, because a tile would show the same line twice (concepts/frontend-design.md,
     * "Lists"). The lightbox keeps both (getLightBoxTitle()).
     *
     * @return string the caption, or "" when it is the title
     */
    public function getCaptionBesideTitle(): string {
        $caption = (string) $this->getFileCaption();
        if ($caption !== '' && self::sameWords($caption, (string) $this->getFileTitle())) {
            return '';
        }

        return $caption;
    }

    /**
     * Whether a text printed beside the image inside its link - a caption on the scrim, the name
     * of the event on a cover - says only what the alt text of the image says (getAltText() with
     * the same position and count; the same words once tags, spaces and case are left aside). The
     * template marks such a text aria-hidden, so the name of the link is the alt once and not
     * twice (axe image-redundant-alt; concepts/frontend-design.md, "Images").
     *
     * @param string $text the HTML of the text
     * @param int|null $position the position the alt text of the image was made with
     * @param int|null $count the count the alt text of the image was made with
     * @return bool
     */
    public function repeatsAltText(string $text, ?int $position = null, ?int $count = null): bool {
        return trim(Container::textFilter()->withoutTags($text)) !== '' && self::sameWords($text, $this->getAltPlainText($position, $count));
    }

    /**
     * Two texts with the same words once their tags, entities, spaces and case are left aside.
     */
    private static function sameWords(string $a, string $b): bool {
        $plain = static function (string $text): string {
            $text = html_entity_decode(Container::textFilter()->withoutTags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $text)), 'UTF-8');
        };

        return $plain($a) === $plain($b);
    }

    /**
     * returns the id of the file
     * @return int
     */
    public function getId() {
        return $this->_file->id;
    }

    /**
     * Checks of the file has an url
     *
     * @return bool
     */
    public function hasUrl() {
        if (isset($this->_file->url) && !empty($this->_file->url)) {
            return true;
        }

        return false;
    }

    /**
     * return the url for this file
     *
     * @return string
     */
    public function getUrl() {
        if (!$this->hasUrl()) {
            return null;
        }
        return $this->_file->url;
    }

    /**
     * returns the creation date as a string with the format YYYYmmddHHiiss
     *
     * @return String
     */
    public function getCreationDateString() {
        return $this->_file->creation_date;
    }

    /**
     * @return DateTime|null
     */
    public function getCreationDate() {

        $dateStr = $this->getCreationDateString();
        if (empty($dateStr)) {
            return null;
        }

        $date = DateTime::createFromFormat('YmdHis', $dateStr);

        return $date;
    }

    /**
     * returns the ordering number of this file
     * @return int
     */
    public function getOrdering() {
        return $this->_file->ordering;
    }

    /**
     * Syncs this file with the database for example.
     */
    public function syncFile() {
        return FolderManager::$SYNC_STATUS_NOSYNC;
    }

    /**
     *
     * @return boolean
     */
    public function isMainImage() {
        return $this->_file->ismainimage;
    }

    public function isMainImageOnly() {
        return $this->_file->ismainimageonly;
    }

    public function getType() {
        return $this->_file->type;
    }

    public function isVideo() {
        return $this->getType() == File::TYPE_VIDEO;
    }

    public function isImage() {
        return !$this->isVideo();
    }

    public function isCartable() {
        return $this->getFolder()->isCartable();
    }

    public function isShareable() {
        return $this->getFolder()->isShareable();
    }

    public function getOriginalFilename() {
        return $this->getFileName();
    }

    public function getExif()
    {
        return $this->exif;
    }

    public function __toString() {
        return $this->getId() . ' ' . $this->getFolderName() . "/" . $this->getFileName();
    }

    public function deleteImageFile() {
        throw new \InvalidArgumentException('unsupported method');
    }

    public function deleteThumbnails() {
        throw new \InvalidArgumentException('unsupported method');
    }

    /**
     * @return ImageTypeSet
     */
    public function getImageTypeSet()
    {
        if (!$this->_imagetypesetResolved) {
            $this->_imagetypeset = $this->resolveOwnImageTypeSet();
            $this->_imagetypesetResolved = true;
        }

        if ($this->_imagetypeset != null) {
            return $this->_imagetypeset;
        }

        return $this->getFolder()->getImageTypeSet();
    }

    /**
     * The own format set of the image if it has one and that is published, else null: the
     * image then sells in the set of its event.
     *
     * @return ImageTypeSet|null
     */
    private function resolveOwnImageTypeSet()
    {
        if (!($this->_imagetypesetid > 0)) {
            return null;
        }

        /**
         * @var ImageTypeSetFactory $imagetypesetFactory
         */
        $imagetypesetFactory = ImageTypeSetFactory::getInstance();
        $imagetypeset = $imagetypesetFactory->getImageTypeSet($this->_imagetypesetid);

        return $imagetypeset->isPublished() ? $imagetypeset : null;
    }

    public function createThumbnails() {

    }
}
