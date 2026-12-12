<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\CartConnector;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\EventMeta;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\LightboxCaption;
use Svenbluege\Component\Eventgallery\Site\Library\View\PageAssets;

defined('ABSPATH') || exit;
/**
 * The ajax layout: the thumbnails of the event, which the inline viewer
 * (EventgalleryJSGallery2.js) distributes over pages, and the stage of the big image. The
 * viewer picks the file of the stage from the lightbox srcset of the anchor (data-eg-srcset)
 * and writes it into the rel attribute of the anchor; until 7.0.0 the template printed a
 * small thumbnail there and the viewer rebuilt the address of every storage itself.
 * The buy bar and the tick of the selection belong to the cart, a control a platform may not
 * have ($this->offers()); the image the stage starts with is asked of the paths port.
 *
 * The viewer builds three buttons on the stage where the layout tells it to - the cart, the
 * cart connector (the link to another shop, Helper\CartConnector) and the share dialog - and
 * reads the link of the last two from every thumbnail. Each stands on a control a platform may
 * not have, so the layout asks the view context before it asks the access policy and the
 * options: a platform without a cart says `false` for the first two and prints no link of the
 * connector, one without the share dialog says `false` for the third and builds no address of
 * a dialog it does not have. The viewer then builds none of them.
 *
 * The parts of the layout are classes, no ids: a page may hold the layout more than once -
 * the page of an event beside the tag of another, or two tags - and the viewer starts one
 * gallery per root. A tag sets $this->showHeader to false and gets no head of the event.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$eventgallery_offersCart = $this->offers('cart');
$eventgallery_offersSharing = $this->offers('sharing');
?>

<div class="ajaxpaging"
    data-showSocialMediaButton='<?php echo esc_attr($eventgallery_offersSharing && $this->access()->canOpenSharing($this->folder)->allowed ? 'true' : 'false') ?>'
    data-showCartButton='<?php echo esc_attr($eventgallery_offersCart && $this->access()->canBuy($this->folder)->allowed ? 'true' : 'false'); ?>'
    data-showCartConnector='<?php echo esc_attr($eventgallery_offersCart && $this->config->getCart()->doShowCartConnector() && $this->folder->isCartable()==1?'true':'false'); ?>'
    data-cartConnectorLinkRel='<?php echo esc_attr($this->config->getCart()->getCartConnectorLinkRel())?>'
    data-maxHeight='<?php echo esc_attr($this->config->getEventAjax()->getMaxHeight()); ?>'
    style="--eg-ajax-thumb: <?php echo esc_attr((int) $this->config->getEventAjax()->getThumbnailSize()); ?>px"
>

    <?php
    $eventgallery_imageCount = 0;
    // the date of the event before the caption of the big image, without the weekday as on every
    // card (Helper\EventMeta; until 7.0.0 Joomla's long DATE_FORMAT_LC1, and today's date for an
    // event without a date)
    $eventgallery_captionDate = $this->config->getEvent()->doShowDate() ? EventMeta::dateText($this->folder) : '';
    ?>

    <?php IF ($this->offers('cart')) { $this->show('imageset/orderimages'); } ?>

    <div class="navigation">
    	<?php IF (!$this->config->getEventAjax()->doShowInfoInline() && ($this->showHeader ?? true)): ?>
        	<div class="information">
        		<?php $this->show('event/ajaxpaging_information'); ?>
        	</div>
        <?php ENDIF; ?>
        <div class="pagerContainer">
            <div class="thumbs">
                <?php /*
                       All thumbnails are rendered into a single page. How many of
                       them fit on a page depends on the width of the browser
                       window, so the JavaScript measures the rendered grid and
                       distributes them across as many pages as needed - see
                       media/frontend/js/jsgallery/EventgalleryJSGallery2.js.
                     */ ?>
                <div class="pageContainer">

                    <div class="page">

                        <?php IF ($this->config->getEventAjax()->doShowInfoInline() && ($this->showHeader ?? true)): ?>
                            <div class="information information-inline">
                                <?php $this->show('event/ajaxpaging_information'); ?>
                            </div>
                        <?php ENDIF; ?>

                        <div class="event-thumbnails">

                        <?php foreach ($this->entries as $eventgallery_entry) :/** @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $entry */
                            $eventgallery_imageCount++;
                            $eventgallery_event = $this->config->getEvent();
                            // what the inline viewer reads on top of the lightbox attributes
                            $eventgallery_attributes = [
                                'data-src' => $eventgallery_entry->getImageUrl(null, null, true),
                                'data-folder' => $eventgallery_entry->getFolderName(),
                                'data-file' => $eventgallery_entry->getFileName(),
                                'data-id' => $eventgallery_entry->getCartItemId(),
                                // the caption of the big image, which the script decodes and writes as markup:
                                // Helper\LightboxCaption builds it
                                'data-description' => LightboxCaption::stage($eventgallery_captionDate, (string) $this->folder->getDisplayName(), $this->t('COM_EVENTGALLERY_EVENT_AJAX_IMAGE_CAPTION_IMAGE') . " $eventgallery_imageCount " . $this->t('COM_EVENTGALLERY_EVENT_AJAX_IMAGE_CAPTION_OF') . " $this->entriesCount", $eventgallery_entry, $eventgallery_event),
                            ];
                            if ($eventgallery_offersCart && $this->config->getCart()->doShowCartConnector()) {
                                $eventgallery_attributes['data-cart-connector-link'] = rawurlencode(CartConnector::getLink($eventgallery_entry));
                            }
                            if ($eventgallery_offersSharing && $this->config->getSocial()->doUseSocialSharingButton()) {
                                $eventgallery_attributes['data-social-sharing-link'] = rawurlencode($this->url(\Svenbluege\Component\Eventgallery\Site\Library\Helper\Route::createShareRoute($eventgallery_entry->getFolderName(), $eventgallery_entry->getFileName(), $this->currentItemid), false));
                            }

                            $this->entry = $eventgallery_entry;
                            // the inline viewer handles the click and opens the lightbox itself: no binding
                            $this->anchorGid = false;
                            $this->anchorClass = 'eg-tile__link event-thumbnail';
                            $this->anchorAttributes = $eventgallery_attributes;
                            // a square of the configured size (--eg-ajax-thumb), the image cropped to it; a
                            // video carries its mark inside the link, so the name of the link says so
                            $this->thumbnail = $this->thumbnailOptions($eventgallery_imageCount - 1, [
                                    'box' => (int) $this->config->getEventAjax()->getThumbnailSize(),
                                    'crop' => true,
                                ]);
                            $this->anchorContentSnippet = 'event/inc/tile_media';
                            ?>

                            <div class="ajax-thumbnail-container">
                                <div class="eg-tile<?php echo esc_attr($eventgallery_entry->isVideo() ? ' eg-tile--video' : '') ?>">
                                    <?php $this->show('event/inc/lightbox_anchor'); ?>
                                    <?php IF ($this->offers('cart')) { $this->show('event/inc/icon_select'); } ?>
                                </div>
                            </div>

                        <?php endforeach ?>

                        </div>
                    </div>

                </div>
            </div>
        </div>
        <nav class="eg-pagination" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PAGING_LABEL')) ?>">
            <ul class="eg-pagination__list"></ul>
        </nav>
    </div>

    <div class="image">

        <div class="bigimageContainer">
            <img src="<?php echo esc_url(Container::paths()->assetUrl(PageAssets::LOADING_IMAGE)) ?>" alt=""
                 class="bigImage"/>
            <div class="bigImageDescription img_overlay img_overlay_fotos overlay_3"><?php echo esc_html($this->t(
                    'COM_EVENTGALLERY_EVENT_AJAX_LOADING'
                )) ?></div>
        </div>

    </div>

</div>
