<?php
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Interface\Image;

defined('ABSPATH') || exit;

// What this template is handed under a name it also uses for a variable of its own.
$eventgallery_file = $file ?? null;
/**
 * The images of an event tag. The layouts of the component (image list, grid, tiles, square, the inline gallery)
 * and the simple thumbnails render the snippets of the component through the loader of the
 * plugin ($this->show()), so an override of a snippet in the site template reaches an article
 * as it reaches an event page; until 7.0.0 the layouts included the snippets by their path.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\ContentTag\TagContext $this the view context of the tag
 * @var \Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder|null $folder the event; null for the
 *      latest images, which come from several events: each image links and joins the lightbox of its own
 *      event
 * @var Image[] $files the images the tag shows
 */
?>

<?php

    if($folder !== null && $this->config->getEventsList()->getEventThumbnailLinkMode() == 'link') {
        $this->link =  $this->url(\Svenbluege\Component\Eventgallery\Site\Library\Helper\Route::createEventRoute($folder->getFolderName(), $folder->getTags(), $folder->getCategoryId()));
    } else {
        unset($this->link);
    }

    $this->entries = $files;
    $this->folder = $folder;
    $this->currentItemid = null;
    $this->rel = 'plugin';
    // the layouts of a tag stand in a container of their own, to which the rules of the
    // breakpoint editor of the tag are scoped (CSSRenderer::renderStyleTagIn())
    $this->breakpointScope = '.plg-eventgallery-list';
?>

<?php IF (in_array($this->mode, ['imagelist', 'grid', 'tiles', 'square'], true)): ?>
    <div class="plg-eventgallery-list">
    <?php IF ($this->mode == 'imagelist'):?>
        <?php
            // the last row keeps the height of a row, as on the event page: until 7.0.0 the tag
            // filled it, and a last row of one portrait image became as wide as the column and
            // taller than the screen
            $this->dofilllastrow = false;
            $this->show('event/imagelist_thumbnails');
        ?>
    <?php ELSEIF ($this->mode == 'grid'):?>
        <?php
            $this->showContent = false;
            $this->show('event/grid_thumbnails');
        ?>
    <?php ELSEIF ($this->mode == 'tiles'):?>
        <?php
            $this->show('event/tiles_thumbnails');
        ?>
    <?php ELSE: ?>
        <?php
            $this->showContent = false;
            $this->show('event/square_thumbnails');
        ?>
    <?php ENDIF ?>
    </div>
<?php ELSEIF ($this->mode == 'ajaxpaging' && $folder !== null): ?>
    <?php
        // the inline gallery of the event page (snippets/event/ajaxpaging): the images of the tag
        // in the strip, paged in the browser, the stage below. The head of the event - its name,
        // date and count - stays out: the text around the tag has its own. The latest images of
        // several events ($folder null) have no stage and fall through to the simple thumbnails.
        $this->entriesCount = count($files);
        $this->showHeader = false;
    ?>
    <div class="plg-eventgallery-list">
        <?php $this->show('event/ajaxpaging'); ?>
    </div>
<?php ELSE: ?>
    <?php
    $this->showContent = false;

    // The rules of the simple thumbnails are in media/frontend/less/content-plugin.less; the width
    // and the aspect ratio of this tag come as custom properties: a whole number and two numbers with
    // a slash (the plugin lets nothing else through), none for image_ratio=none - the images keep
    // their own aspect ratio.
    $eventgallery_ratio = (string)$this->config->getLegacy('image_ratio', '1:1');
    $eventgallery_thumbWidth = (int)$this->config->getLegacy('thumb_width');
    $eventgallery_style = '--eg-plg-thumb-width: ' . $eventgallery_thumbWidth . 'px;';
    if ($eventgallery_ratio !== 'none') {
        $eventgallery_style .= ' --eg-plg-thumb-ratio: ' . str_replace(':', '/', $eventgallery_ratio) . ';';
    }
    if ($this->mode == 'hidden') {
        $eventgallery_style .= ' display: none;';
    }
    // the box of a thumbnail: the width of the tag, the height by its ratio; with the ratio
    // "none" the image keeps its own proportions
    $eventgallery_box = $eventgallery_thumbWidth;
    if ($eventgallery_ratio !== 'none' && preg_match('/^(\d+):(\d+)$/', $eventgallery_ratio, $eventgallery_parts) && (int) $eventgallery_parts[1] > 0) {
        $eventgallery_box = [$eventgallery_thumbWidth, (int) round($eventgallery_thumbWidth * (int) $eventgallery_parts[2] / (int) $eventgallery_parts[1])];
    }
    $eventgallery_index = 0;
    ?>

    <div class="plg-eventgallery-event" style="<?php echo esc_attr($eventgallery_style); ?>">
        <div class="thumbnails" <?php $this->showAttributes($this->config->getSlider()->getAttributes('.eg-tile')); ?>>
            <?php foreach($files as $eventgallery_file): $this->entry = $eventgallery_file;
                /** @var Image $file */
                // every simple thumbnail is an eg-tile: the link around the image, the corner controls beside it;
                // every image of a hidden tag is lazy, so the browser never loads one; a video which the
                // lightbox plays carries the play mark; the tile is never wider than the column
                // (content-plugin.less), so the image is fluid: never asked for wider than the screen
                $eventgallery_playsVideo = $eventgallery_file->isVideo() && $this->config->getEventsList()->getEventThumbnailLinkMode() != 'link';
                $this->thumbnail = $this->thumbnailOptions($eventgallery_index++, ['box' => $eventgallery_box, 'crop' => $eventgallery_ratio !== 'none', 'fluid' => true] + ($this->mode == 'hidden' ? ['loading' => 'lazy'] : []));
                $eventgallery_event = $folder ?? $eventgallery_file->getFolder();
                ?>
                <div class="eg-tile<?php echo esc_attr($eventgallery_playsVideo ? ' eg-tile--video' : ''); ?>">
                <?php IF ($this->config->getEventsList()->getEventThumbnailLinkMode() == 'link'): ?>
                    <a class="eg-tile__link" href="<?php echo esc_url($this->url(\Svenbluege\Component\Eventgallery\Site\Library\Helper\Route::createEventRoute($eventgallery_event->getFolderName(), $eventgallery_event->getTags(), $eventgallery_event->getCategoryId()))) ?>"><span class="eg-tile__media"><?php $this->showThumbnail($eventgallery_file, $this->thumbnail); ?></span></a>
                <?php ELSE:
                    $this->anchorGid = 'galleryplugin' . md5($eventgallery_event->getFolderName());
                    $this->anchorClass = 'eg-tile__link';
                    $this->anchorAttributes = [];
                    $this->anchorContentSnippet = 'event/inc/tile_media';
                    $this->show('event/inc/lightbox_anchor');
                ENDIF ?>
                <div class="eg-tile__controls eventgallery-icon-container"><?php $this->show('event/inc/icons'); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

<?php ENDIF ?>
