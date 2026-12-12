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
 * @var LineitemContainer $lineitemcontainer
 */
$eventgallery_lineitemcontainer = $this->lineitemcontainer;
?>

<div class="basic-information eg-review-grid">
    <?php IF (!$eventgallery_lineitemcontainer->getShippingMethod()->needsAddressData()): ?>
        <p class="basic-name">
            <strong><?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_USERDATA_NAME_LABEL')) ?></strong><br />
            <?php echo esc_html($eventgallery_lineitemcontainer->getFirstname()) ?> <?php echo esc_html($eventgallery_lineitemcontainer->getLastname()) ?>
        </p>
    <?php ENDIF; ?>

    <p class="basic-email"><strong><?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_USERDATA_EMAIL_LABEL')) ?></strong><br />
        <?php echo esc_html($eventgallery_lineitemcontainer->getEMail()) ?>
    </p>

    <?php IF (!empty($eventgallery_lineitemcontainer->getPhone())):?>
        <p class="basic-phone"><strong><?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_USERDATA_PHONE_LABEL')) ?></strong><br />
            <?php echo esc_html($eventgallery_lineitemcontainer->getPhone()) ?>
        </p>
    <?php ENDIF; ?>

    <?php IF (null != $eventgallery_lineitemcontainer->getBillingAddress() && !empty($eventgallery_lineitemcontainer->getBillingAddress()->getTaxId()) ):?>
        <p class="basic-vat"><strong><?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_BILLINGFORM_TAXID_LABEL')) ?></strong><br />
            <?php echo esc_html($eventgallery_lineitemcontainer->getBillingAddress()->getTaxId()); ?>
        </p>
    <?php ENDIF; ?>

    <?php IF (!empty($eventgallery_lineitemcontainer->getMessage())):?>
        <p class="basic-message"><strong><?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_USERDATA_MESSAGE_LABEL')) ?></strong><br />
            <?php echo esc_html($eventgallery_lineitemcontainer->getMessage()) ?>
        </p>
    <?php ENDIF; ?>


</div>
