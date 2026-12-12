<?php
/**
 * @package     Sven.Bluege
 * @subpackage  plg_content_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;
/**
 * One image of an image tag: a plain image (mode raw), a link to its event (mode link) or an
 * anchor which opens the lightbox (modes lightbox and hidden), as the image alone or as a figure
 * with its title and caption. The linked image is an eg-tile--inline: the link around the image
 * and, hidden beside it, the corner controls the lightbox reads its share, download and cart
 * addresses from. The snippets of the component render through the loader of the plugin
 * ($this->show()).
 *
 * Every mode prints the one image of the thumbnail tag: eg-plg-img in the width of the tag and
 * its own proportions, eg-plg-img--square when the tag crops (content-plugin.less), never wider
 * than the column. The CSS classes of the tag stand on the outermost element only: the figure,
 * the tile of a linked image, or the plain image. Until 7.0.0 they stood on the link and on the
 * image, so a float class floated both and doubled the margin.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $file
 * @var \Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder $folder the event of the image
 * @var \Svenbluege\Component\Eventgallery\Site\Library\ContentTag\TagContext $this the view context of the tag
 */

$eventgallery_cssClass = trim((string) $this->cssClass);
$eventgallery_thumbWidth = (int) $this->config->getLegacy('thumb_width');
$eventgallery_crop = $this->doCrop === true;
$eventgallery_isFigure = $this->attr == 'figure';
$eventgallery_isRaw = $this->mode == 'raw';
// the width of the tag for the tile of a linked image, which has no width of its own
$eventgallery_widthStyle = '--eg-plg-thumb-width: ' . $eventgallery_thumbWidth . 'px;';

$eventgallery_imageClass = 'eg-plg-img' . ($eventgallery_crop ? ' eg-plg-img--square' : '') . ($eventgallery_isRaw && !$eventgallery_isFigure && $eventgallery_cssClass !== '' ? ' ' . $eventgallery_cssClass : '');
$eventgallery_tileClass = 'eg-tile eg-tile--inline' . (!$eventgallery_isFigure && $eventgallery_cssClass !== '' ? ' ' . $eventgallery_cssClass : '');

// the image in the width of the tag: a square when the tag crops, else in its own
// proportions; the ladder in srcset, so a screen with a high pixel density gets a sharp one,
// and never asked for wider than the screen, because the stylesheet caps it at the column
$eventgallery_thumbnail = ['box' => $eventgallery_thumbWidth, 'crop' => $eventgallery_crop, 'fluid' => true, 'class' => $eventgallery_imageClass];
?>
<?php IF ($eventgallery_isFigure): ?>
<div class="eventgallery-figure-wrapper<?php echo esc_attr($eventgallery_cssClass !== '' ? ' ' . $eventgallery_cssClass : ''); ?>">
<figure class="eventgallery-figure">
<?php ENDIF ?>

    <?php IF ($eventgallery_isRaw):?>
    <?php
        $this->showThumbnail($file, $eventgallery_thumbnail);
    ?>
    <?php ELSE: ?>
        <?php
        $this->entry = $file;
        $this->folder = $folder;
        $this->currentItemid = null;
        $this->showContent = false;
        $this->rel = 'plugin';
        ?>
        <?php $eventgallery_playsVideo = $file->isVideo() && ($this->mode == 'lightbox' || $this->mode == 'hidden'); ?>
        <span class="<?php echo esc_attr($eventgallery_tileClass . ($eventgallery_playsVideo ? ' eg-tile--video' : '')); ?>" style="<?php echo esc_attr($eventgallery_widthStyle); ?>">
        <?php IF ($this->mode == 'lightbox' || $this->mode == 'hidden'):
            $this->anchorGid = 'galleryplugin' . md5($folder->getFolderName());
            $this->anchorClass = 'eg-tile__link';
            $this->anchorAttributes = [];
            // a video which the lightbox plays carries the play mark inside its link
            $this->thumbnail = $eventgallery_thumbnail;
            $this->anchorContentSnippet = 'event/inc/tile_media';
            $this->show('event/inc/lightbox_anchor');
            ?><span class="eg-tile__controls eventgallery-icon-container" hidden><?php $this->show('event/inc/icons'); ?></span><?php
        ELSE: ?>
        <a class="eg-tile__link" href="<?php echo esc_url($this->url(\Svenbluege\Component\Eventgallery\Site\Library\Helper\Route::createEventRoute($folder->getFolderName(), $folder->getTags(), $folder->getCategoryId()))) ?>"><span class="eg-tile__media"><?php $this->showThumbnail($file, $eventgallery_thumbnail); ?></span></a>
        <?php ENDIF ?>
        </span>

    <?php ENDIF ?>

<?php IF ($eventgallery_isFigure): ?>
    <figcaption class="eventgallery-figcaption">
        <span class="eventgallery-file-title"><?php echo wp_kses_post($file->getFileTitle()) ?></span>
        <span class="eventgallery-file-caption"><?php echo wp_kses_post($file->getFileCaption()) ?></span>
    </figcaption>
</figure>
</div>
<?php ENDIF ?>
