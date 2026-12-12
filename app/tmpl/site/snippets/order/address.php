<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Address;
use Svenbluege\Component\Eventgallery\Site\Library\Common\GeoObjects;

defined('ABSPATH') || exit;
/**
 * @var \Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main $config;
 */
$eventgallery_config = $this->config;
/**
 * @var Address $address
 */
$eventgallery_address = $this->address;

/**
* PARAMS:
* - address
*/


/*
US Format

Name
Street Address or PO Box
City, State, Zip

EU Format

Name
Street address
Zip, City
State
*/
?>

<?php IF (!empty($eventgallery_address->getCompanyName())):?>
    <?php echo esc_html($eventgallery_address->getCompanyName()); ?><br/>
<?php ENDIF; ?>
<?php echo esc_html($eventgallery_address->getFirstName()); ?> <?php echo esc_html($eventgallery_address->getLastName()) ?> <br/>
<?php echo esc_html($eventgallery_address->getAddress1()); ?><br/>
<?php IF (!empty($eventgallery_address->getAddress2())):?>
    <?php echo esc_html($eventgallery_address->getAddress2()); ?><br/>
<?php ENDIF; ?>
<?php IF (!empty($eventgallery_address->getAddress3())):?>
    <?php echo esc_html($eventgallery_address->getAddress3()); ?><br/>
<?php ENDIF; ?>

<?php IF ($eventgallery_config->getCheckout()->getAddressFormat() == 'us'): ?>
    <?php echo esc_html($eventgallery_address->getCity()); ?>,
    <?php IF (!empty($eventgallery_address->getState())):?>
        <?php echo esc_html(GeoObjects::getStateID($eventgallery_address->getState())); ?>,
    <?php ENDIF; ?>
    <?php echo esc_html($eventgallery_address->getZip()); ?>

    <?php IF (!empty($eventgallery_address->getCountry())):?>
        <br/><?php echo esc_html(GeoObjects::getCountryName($eventgallery_address->getCountry())); ?>
    <?php ENDIF; ?>
<?PHP ELSE: ?>
    <?php echo esc_html($eventgallery_address->getZip()); ?> <?php echo esc_html($eventgallery_address->getCity()); ?>
    <?php IF (!empty($eventgallery_address->getState())):?>
        <br/><?php echo esc_html(GeoObjects::getStateName($eventgallery_address->getState())); ?>
    <?php ENDIF; ?>
    <?php IF (!empty($eventgallery_address->getCountry())):?>
        <br/><?php echo esc_html(GeoObjects::getCountryName($eventgallery_address->getCountry())); ?>
    <?php ENDIF; ?>
<?PHP ENDIF; ?>

<?php IF (isset($this->edit) && $this->edit == true) :?>
    <p class="eg-review-edit">
        <a class="eg-btn eg-btn--secondary eg-btn--sm" href="<?php echo esc_url($this->url(
            "index.php?option=com_eventgallery&view=checkout&task=change"
        )) ?>"><?php $this->showIcon('edit'); ?>&nbsp;<?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_REVIEW_FORM_CHANGE')) ?></a>
    </p>
<?php ENDIF ?>
