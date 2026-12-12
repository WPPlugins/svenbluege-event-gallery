<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The title and the caption of the image of a line item, in the rows of the cart and of the
 * checkout. Both are texts of the site owner (richText()).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem $this->lineitem
 */

$eventgallery_config = $this->config;
$eventgallery_lineitem = $this->lineitem;
?>
<?php IF($eventgallery_config->getCheckout()->doShowFileDetails($eventgallery_lineitem->getFileTitle(), $eventgallery_lineitem->getFileCaption())): ?>
    <div class="image-details">

        <?php IF($eventgallery_config->getCheckout()->doShowFileTitle($eventgallery_lineitem->getFileTitle())): ?>
            <span class="eg-file-title">
                <?php echo wp_kses_post($eventgallery_lineitem->getFileTitle())?>
            </span>
        <?php ENDIF; ?>

        <?php IF($eventgallery_config->getCheckout()->doShowFileCaption($eventgallery_lineitem->getFileCaption())): ?>
            <span class="eg-file-caption">
                <?php echo wp_kses_post($eventgallery_lineitem->getFileCaption())?>
            </span>
        <?php ENDIF; ?>

    </div>
<?php ENDIF; ?>
