<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Helper\ScalePriceWords;
use Svenbluege\Component\Eventgallery\Site\Library\Pricing\ScalePriceState;

defined('ABSPATH') || exit;

/**
 * The scale prices of a format as one eg-scale (concepts/image-selling.md, "Scale prices"):
 * the tiers as tiles or the packages as rows (imageset/scaleprice/tiers), in the format dialog
 * where the cart stands (imageset/scaleprice/progress), and the sentence on what counts.
 *
 * $this->scalestate is the Library\Pricing\ScalePriceState. $this->scalecontext "cart" is the
 * panel *All tiers* of a cart row, which leaves out the progress - the row prints it itself.
 * data-imagetypeid names the format; data-tier the scale prices which apply (the first quantity of
 * the tier, the sizes of the packages used; empty at the price of the format), and data-announce
 * the short sentence the live region of the dialog says when they change, so a screen reader
 * hears a new price once and not every item (minicart/ScalePriceView.ts).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var ScalePriceState $this->scalestate
 */
$eventgallery_state = $this->scalestate;
$eventgallery_inCart = ($this->scalecontext ?? 'dialog') === 'cart';

$eventgallery_active = [];
foreach ($eventgallery_state->getTiers() as $eventgallery_tier) {
    if ($eventgallery_tier->isActive() && !$eventgallery_tier->isBase() && $eventgallery_state->getQuantity() > 0) {
        $eventgallery_active[] = $eventgallery_tier->getFrom();
    }
}
$eventgallery_note = 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_' . strtoupper($eventgallery_state->getType()) . '_' . strtoupper($eventgallery_state->getScope());
?>
<div class="eg-scale"
     data-imagetypeid="<?php echo esc_attr((int) $eventgallery_state->getImageType()->getId()) ?>"
     data-tier="<?php echo esc_attr(implode(',', $eventgallery_active)) ?>"
     data-announce="<?php echo esc_attr(ScalePriceWords::announcement($eventgallery_state)) ?>">
    <?php $this->show('imageset/scaleprice/tiers'); ?>
    <?php IF (!$eventgallery_inCart): ?>
        <?php $this->show('imageset/scaleprice/progress'); ?>
    <?php ENDIF; ?>
    <p class="eg-scale__note"><?php echo esc_html($this->t($eventgallery_note)) ?></p>
</div>
