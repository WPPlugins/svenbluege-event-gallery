<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;

defined('ABSPATH') || exit;

/**
 * What the shipping method and the surcharge have to say on the review (their review
 * content) or on the confirmation and the order page (their confirm content); nothing
 * when both are silent. What the methods say is a text of the site owner or of the method
 * plugin, which may hold markup (richText()).
 *
 * @var LineitemContainer $lineitemcontainer
 */
$eventgallery_lineitemcontainer = $this->lineitemcontainer;
$eventgallery_contentShipping = "";
$eventgallery_contentSurcharge = "";

if ($eventgallery_lineitemcontainer->getShippingMethodServiceLineItem() != NULL) {
    if (isset($this->isReview) && $this->isReview == true) {
        $eventgallery_contentShipping = $eventgallery_lineitemcontainer->getShippingMethodServiceLineItem()->getMethod()->getMethodReviewContent($eventgallery_lineitemcontainer, false);
    } else {
        $eventgallery_contentShipping = $eventgallery_lineitemcontainer->getShippingMethodServiceLineItem()->getMethod()->getMethodConfirmContent($eventgallery_lineitemcontainer, false);
    }
}
if ($eventgallery_lineitemcontainer->getSurchargeServiceLineItem() != NULL) {
    if (isset($this->isReview) && $this->isReview == true) {
        $eventgallery_contentSurcharge = $eventgallery_lineitemcontainer->getSurchargeServiceLineItem()->getMethod()->getMethodReviewContent($eventgallery_lineitemcontainer, false);
    } else {
        $eventgallery_contentSurcharge = $eventgallery_lineitemcontainer->getSurchargeServiceLineItem()->getMethod()->getMethodConfirmContent($eventgallery_lineitemcontainer, false);
    }
}

if (empty($eventgallery_contentShipping) && empty($eventgallery_contentSurcharge)) {
    return;
}

?>

<div class="methodinformation eg-review-methods">
    <?php IF (!empty($eventgallery_contentShipping)): ?>
        <p class="shipping-content">
            <?php echo wp_kses_post($eventgallery_contentShipping) ?>
        </p>
    <?php ENDIF; ?>

    <?php IF (!empty($eventgallery_contentSurcharge)): ?>
        <p class="surcharge-content">
            <?php echo wp_kses_post($eventgallery_contentSurcharge) ?>
        </p>
    <?php ENDIF; ?>
</div>
