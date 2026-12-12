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
 * The two forms behind the promotion code fields: the one the field and its button send,
 * and the one the remove buttons of the codes send.
 *
 * The fields themselves belong between the order summary and the buttons of the
 * page, and that place is inside the cart or checkout form. A form cannot be
 * nested inside another one, so only these two carriers are rendered outside of
 * it. The visible fields in the order/promotioncode snippet point at them through
 * their form attribute, which associates them with the form no matter where
 * they sit in the document. Both forms post, and both carry the form token where the
 * platform has one (the control "formtoken" of $this->offers()); a code is removed by
 * the POST of the second one only (CartController::removePromotionCode()).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */

// Read as a plain property because View::get() asks the model rather than the
// values the calling template passed in.
$eventgallery_returnview = isset($this->returnview) && $this->returnview == 'checkout' ? 'checkout' : 'cart';

// the two carriers are written once, by the id the fields point at and the task they post to
$eventgallery_carriers = [
    'eventgallery-promotioncode-form' => 'applyPromotionCode',
    'eventgallery-promotioncode-remove-form' => 'removePromotionCode',
];

?>
<?php foreach ($eventgallery_carriers as $eventgallery_id => $eventgallery_task): ?>
<form id="<?php echo esc_attr($eventgallery_id) ?>"
      action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=cart&task=' . $eventgallery_task)) ?>"
      method="post" class="promotioncode-carrier" hidden>
    <input type="hidden" name="returnview" value="<?php echo esc_attr($eventgallery_returnview) ?>"/>
    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
</form>
<?php endforeach ?>
