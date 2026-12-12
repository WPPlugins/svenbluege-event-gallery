<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route as EventgalleryRoute;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ThumbnailOptions;

defined('ABSPATH') || exit;

// What this template is handed under a name it also uses for a variable of its own.
$eventgallery_file = $file ?? null;
/**
 * The page a shared link opens, the mini page (concepts/sharing.md): the head of the event -
 * its name as the heading of the page and its date -, the image in a figure with the words
 * about it, linked to the target, and the ways on: the image on its page in the gallery and
 * the target itself, the event or, with "Share article links", the article it was shared
 * from. The title of the document and the tags a social network reads come from the page
 * assembler (Library\Page\ImagePage, Helper\OpenGraph); until 7.0.0 this template replaced the
 * title with the title of the image, which most images have not, so the page had an empty
 * <title> (SHR-4), and showed no heading and no way into the gallery but page 1 of the event
 * (SHR-5).
 *
 * The template keeps the output contract (concepts/output-contract.md) and names no platform.
 * Two things it asks its view for, because they are the platform's: the article the image was
 * shared from, taken only as a page of this site ($this->articlePath(); on Joomla
 * SitePath::fromUrl() of the request parameter `articleurl`, security/EGSA-2026-08.md), and
 * the script which sends a visitor on with the link type "Image Page with Redirect"
 * ($this->showRedirect(): Joomla prints it where the call stands, with the target encoded by
 * json_encode() and the JSON_HEX_* flags). The target is printed escaped in the links.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $file
 */

$eventgallery_file = $this->model->file;

$eventgallery_linkLabel = $this->t('COM_EVENTGALLERY_SINGLEIMAGE_MINIPAGE_OPEN_EVENT');
// The address the image links and, with the link type "Image Page with Redirect", the page
// goes to. Built without the &amp; of an XHTML link: it is escaped where it is printed.
$eventgallery_targetUrl = $this->url('index.php?option=com_eventgallery&view=event&folder=' . rawurlencode((string) $eventgallery_file->getFolderName()), false);
$eventgallery_isArticle = false;

// The article the image was shared from, taken only as a page of this site, with the option
// "Share article links".
$eventgallery_articlePath = $this->articlePath();
if ($eventgallery_articlePath !== null) {
    $eventgallery_targetUrl = $eventgallery_articlePath;
    $eventgallery_linkLabel = $this->t('COM_EVENTGALLERY_SINGLEIMAGE_MINIPAGE_OPEN_ARTICLE');
    $eventgallery_isArticle = true;
}

// the page of the image in the gallery: its toolbar leads through the event and to the cart
$eventgallery_imagePageUrl = $this->url(EventgalleryRoute::createImageRoute($eventgallery_file->getFolderName(), $eventgallery_file->getFileName(), $this->currentItemid)) . '#image';
$eventgallery_isVideo = $eventgallery_file->isVideo();

?>
<?php IF ($this->config->getSocial()->getSharingLinkType() == 'singleimage_to_event') { $this->showRedirect($eventgallery_targetUrl); } ?>

<div class="eg-minipage">
    <?php
    // the head of the event: the name as the heading of the page, the date below it
    $this->headerPaging = false;
    $this->headerText = false;
    $this->show('event/inc/header');
    ?>

    <figure class="<?php echo esc_attr('eg-minipage__figure' . ($eventgallery_isVideo ? ' eg-minipage__figure--video' : '')) ?>">
        <a class="eg-minipage__link" href="<?php echo esc_url($eventgallery_targetUrl) ?>" style="<?php echo esc_attr($this->imageBoxStyle()) ?>">
            <?php
            [$eventgallery_position, $eventgallery_count] = $this->placeOfTheImage();
            $this->showThumbnail($eventgallery_file, [
                'sizes' => ThumbnailOptions::SIZES_PAGE,
                'loading' => 'eager',
                'priority' => true,
                'class' => 'eg-minipage__image',
                'position' => $eventgallery_position,
                'count' => $eventgallery_count,
            ]); ?>
            <?php IF ($eventgallery_isVideo) { $this->show('event/inc/video_badge'); } ?>
        </a>
        <?php
        // the words about the image, as the caption of the figure, without the hits
        $this->descriptionTag = 'figcaption';
        $this->descriptionHits = null;
        $this->show('singleimage/description');
        ?>
    </figure>

    <p class="eg-minipage__actions">
        <?php IF (!$eventgallery_isArticle): ?>
            <a class="eg-btn eg-btn--primary" href="<?php echo esc_url($eventgallery_imagePageUrl) ?>"><?php echo esc_html($this->t($eventgallery_isVideo ? 'COM_EVENTGALLERY_SINGLEIMAGE_MINIPAGE_OPEN_VIDEO' : 'COM_EVENTGALLERY_SINGLEIMAGE_MINIPAGE_OPEN_IMAGE')) ?></a>
        <?php ENDIF ?>
        <a class="<?php echo esc_attr('eg-btn ' . ($eventgallery_isArticle ? 'eg-btn--primary' : 'eg-btn--secondary')) ?>" href="<?php echo esc_url($eventgallery_targetUrl) ?>"><?php echo esc_html($eventgallery_linkLabel);?></a>
    </p>
</div>
