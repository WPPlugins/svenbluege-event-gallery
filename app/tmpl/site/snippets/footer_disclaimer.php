<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;

defined('ABSPATH') || exit;
/**
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */

?>

<?php
$eventgallery_disclaimerObject = new Localizablestring($this->config->getCheckout()->getFooterDisclaimer());
$eventgallery_disclaimer = !empty($eventgallery_disclaimerObject->get())?$eventgallery_disclaimerObject->get():'';

?>

<?php IF ($this->config->getCart()->doUseCart() && $eventgallery_disclaimer!=''): ?>

<div class="eventgallery-footer-disclaimer">
    <small><?php echo wp_kses_post($eventgallery_disclaimer); ?></small>
</div>

<?php ENDIF; ?>
