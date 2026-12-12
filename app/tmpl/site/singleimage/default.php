<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
use Svenbluege\Component\Eventgallery\Site\Library\Common\View;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route as EventgalleryRoute;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ThumbnailOptions;
defined('ABSPATH') || exit;

/**
 * The single image page (concepts/frontend-design.md, "The single image page"): the head of
 * the event, the toolbar with the way through the gallery and the actions of the image, and
 * the figure with the image - or the player of a video - and its caption. The toolbar carries the id "image":
 * the links of the toolbar lead to it, so the next page opens with the toolbar and the photo
 * at the top and not with the head of the event, which is what a phone held sideways needs.
 *
 * The page keeps the output contract (concepts/output-contract.md) and names no platform. What
 * a platform may not have yet it asks about first ($this->offers()): the mini cart and the two
 * cart actions of the image (singleimage/cart_actions), and the share button.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration|View $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $this->file the image
 * @var object $this->model the neighbours of the image and its place in the event: firstFile, prevFile, nextFile, lastFile, position, overallcount, currentLimitStart
 * @var object|null $this->category the category the visitor came through (its id)
 */
$eventgallery_image = $this->file;
$eventgallery_category = $this->category;
$eventgallery_model = $this->model;

// the pages of the neighbours, with the category and the menu item of this page
$eventgallery_imageRoute = function ($eventgallery_neighbour) {
    return $this->url(EventgalleryRoute::createImageRoute($eventgallery_neighbour->getFolderName(), $eventgallery_neighbour->getFileName(), $this->currentItemid, $this->catid)) . '#image';
};
$eventgallery_isCurrent = function ($eventgallery_neighbour) use ($eventgallery_image) {
    return $eventgallery_neighbour === null || $eventgallery_neighbour->getId() == $eventgallery_image->getId();
};

// the overview: the page of the event the image is on
$eventgallery_overviewLink = EventgalleryRoute::createEventPageRoute($this->folder->getFolderName(), $this->currentItemid, isset($eventgallery_category) ? $eventgallery_category->id : null);
if ($eventgallery_model->currentLimitStart > 0) {
    $eventgallery_overviewLink .= "&limitstart=" . $eventgallery_model->currentLimitStart;
}

// a video plays on the page and is bought as a video
$eventgallery_isVideo = $eventgallery_image->isVideo();

$this->headerPaging = false;
$this->headerText = false;
?>

<?php IF ($this->offers('cart')) { $this->show('cart'); } ?>

<div id="singleimage" class="eg-singleimage">

    <?php $this->show('event/inc/header'); ?>

    <div class="eg-singleimage__toolbar" id="image">
        <nav class="eg-singleimage__nav" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SINGLEIMAGE_NAV_LABEL')) ?>">
            <a class="eg-btn eg-btn--secondary eg-btn--icon singleimage-overview" href="<?php echo esc_url($this->url($eventgallery_overviewLink)); ?>" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SINGLEIMAGE_NAV_OVERVIEW')) ?>" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SINGLEIMAGE_NAV_OVERVIEW')) ?>"><?php $this->showIcon('list'); ?></a>

            <?php IF (!$eventgallery_isCurrent($eventgallery_model->firstFile)): ?>
                <a class="eg-btn eg-btn--secondary eg-btn--icon eg-singleimage__edge singleimage-first" href="<?php echo esc_url($eventgallery_imageRoute($eventgallery_model->firstFile)); ?>" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SINGLEIMAGE_NAV_START')) ?>" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SINGLEIMAGE_NAV_START')) ?>"><?php $this->showIcon('chevrons-left', 'eg-icon--rtl-flip'); ?></a>
            <?php ENDIF ?>

            <?php IF (!$eventgallery_isCurrent($eventgallery_model->prevFile)): ?>
                <a class="eg-btn eg-btn--secondary eg-btn--icon singleimage-prev" id="prev_image" href="<?php echo esc_url($eventgallery_imageRoute($eventgallery_model->prevFile)); ?>" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SINGLEIMAGE_NAV_PREV')) ?>" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SINGLEIMAGE_NAV_PREV')) ?>"><?php $this->showIcon('chevron-left', 'eg-icon--rtl-flip'); ?></a>
            <?php ELSE: ?>
                <span class="eg-btn eg-btn--secondary eg-btn--icon singleimage-prev" aria-disabled="true" aria-hidden="true"><?php $this->showIcon('chevron-left', 'eg-icon--rtl-flip'); ?></span>
            <?php ENDIF ?>

            <span class="eg-singleimage__position"><?php echo esc_html((int) $eventgallery_model->position); ?> / <?php echo esc_html((int) $eventgallery_model->overallcount); ?></span>

            <?php IF (!$eventgallery_isCurrent($eventgallery_model->nextFile)): ?>
                <a class="eg-btn eg-btn--secondary eg-btn--icon singleimage-next" id="next_image" href="<?php echo esc_url($eventgallery_imageRoute($eventgallery_model->nextFile)); ?>" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SINGLEIMAGE_NAV_NEXT')) ?>" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SINGLEIMAGE_NAV_NEXT')) ?>"><?php $this->showIcon('chevron-right', 'eg-icon--rtl-flip'); ?></a>
            <?php ELSE: ?>
                <span class="eg-btn eg-btn--secondary eg-btn--icon singleimage-next" aria-disabled="true" aria-hidden="true"><?php $this->showIcon('chevron-right', 'eg-icon--rtl-flip'); ?></span>
            <?php ENDIF ?>

            <?php IF (!$eventgallery_isCurrent($eventgallery_model->lastFile)): ?>
                <a class="eg-btn eg-btn--secondary eg-btn--icon eg-singleimage__edge singleimage-last" href="<?php echo esc_url($eventgallery_imageRoute($eventgallery_model->lastFile)); ?>" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SINGLEIMAGE_NAV_END')) ?>" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SINGLEIMAGE_NAV_END')) ?>"><?php $this->showIcon('chevrons-right', 'eg-icon--rtl-flip'); ?></a>
            <?php ENDIF ?>
        </nav>

        <div class="eg-singleimage__actions">
            <?php IF (!$eventgallery_isVideo): ?>
                <a class="eg-btn eg-btn--secondary eg-btn--icon singleimage-zoom" href="<?php echo esc_url($eventgallery_image->getImageUrl(NULL, NULL, true)) ?>" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SINGLEIMAGE_NAV_ZOOM')) ?>" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SINGLEIMAGE_NAV_ZOOM')) ?>"><?php $this->showIcon('zoom'); ?></a>
            <?php ENDIF ?>

            <?php IF ($this->offers('sharing') && $this->access()->canOpenSharing($eventgallery_image)->allowed):?>
                <button type="button" class="eg-btn eg-btn--secondary eg-btn--icon social-share-button social-share-button-open" data-href="<?php echo esc_url($this->url(EventgalleryRoute::createShareRoute($eventgallery_image->getFolderName(), $eventgallery_image->getFileName(), $this->currentItemid))); ?>" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SOCIAL_SHARE'))?>" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SOCIAL_SHARE'))?>"><?php $this->showIcon('share'); ?></button>
            <?php ENDIF ?>

            <?php IF ($this->offers('cart')) { $this->show('singleimage/cart_actions'); } ?>
        </div>
    </div>

    <figure class="eg-singleimage__figure">
        <?php
        // The one image of the page, rendered by the server and sized by the stylesheet
        // (singleimage.less): as wide as the page at most, never wider than the file and
        // never taller than the screen (--eg-si-width and --eg-si-ratio carry the width and
        // the proportions of the file); the browser picks the file from the ladder, and the
        // image loads eagerly with a high priority, because it is the largest content of
        // the page. Until 7.0.0 the page was an image list of one lazy thumbnail which the
        // layout script sized.
        $eventgallery_imageWidth = (int) $eventgallery_image->getLightboxImageWidth();
        $eventgallery_imageHeight = (int) $eventgallery_image->getLightboxImageHeight();
        $eventgallery_sizeStyle = $this->imageBoxStyle();
        if ($eventgallery_isVideo):
            // A video plays on its page, in the box an image takes, with the controls of the
            // browser (their full screen instead of the zoom into the lightbox). Nothing of it
            // loads before the visitor presses play (preload none, shared hosting): the poster
            // is a thumbnail of the ladder, the file the address the site hands out for it -
            // the file of a public event, the video route of one which is not public. Until
            // 7.0.0 the page showed the poster as a still image.
            ?>
            <div class="eg-singleimage__player" style="<?php echo esc_attr($eventgallery_sizeStyle); ?>">
                <video class="eg-singleimage__video" id="bigvideo" src="<?php echo esc_url((string) $eventgallery_image->getVideoUrl()); ?>" poster="<?php echo esc_url($eventgallery_image->getThumbnailUrlFor(1024)); ?>"<?php IF ($eventgallery_imageWidth > 0 && $eventgallery_imageHeight > 0): ?> width="<?php echo esc_attr($eventgallery_imageWidth); ?>" height="<?php echo esc_attr($eventgallery_imageHeight); ?>"<?php ENDIF ?> controls playsinline preload="none" data-pid="<?php echo esc_attr((int) $eventgallery_image->getId()); ?>" aria-label="<?php echo esc_attr($eventgallery_image->getAltText($eventgallery_model->position, $eventgallery_model->overallcount)); ?>"></video>
            </div>
            <?php
        else:
            $this->entry = $eventgallery_image;
            $this->anchorGid = 'singleimage';
            $this->anchorClass = 'eg-singleimage__link';
            $this->anchorAttributes = ['id' => 'bigimagelink', 'style' => $eventgallery_sizeStyle];
            $this->thumbnail = [
                'sizes' => ThumbnailOptions::SIZES_PAGE,
                'loading' => 'eager',
                'priority' => true,
                'class' => 'eg-singleimage__image',
            ];
            $this->anchorContentSnippet = 'event/inc/anchor_thumbnail';
            $this->show('event/inc/lightbox_anchor');
        endif;

        // the caption: the title, the caption, the EXIF data and the file name of the image,
        // as the options show them, and the hits of the image
        $this->descriptionTag = 'figcaption';
        $this->descriptionHits = $eventgallery_image->getHitCount() > 0 && $this->config->getEventPageable()->doShowImageHits() ? (int) $eventgallery_image->getHitCount() : null;
        $this->show('singleimage/description');
        ?>
    </figure>

</div>

<?php $this->show('footer_disclaimer'); ?>
