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
 * Where the cart stands among the scale prices ($this->scalestate) - while it has none of the
 * format nothing to see (below): for a price per item which drops "12 in your cart · 8 more to 1.49 per item" (or
 * "the best price is reached") above a bar of the way from the tier to the next one; for
 * packages how the items are packed, "30 in your cart: 1 × 25-pack + 5 single items = 22.50
 * (−7.50)". The bar is decoration, the sentence says it. The words come from
 * ScalePriceWords::status() as plain text; this snippet puts the markup around them (the count
 * muted, the missing items and the total in bold).
 *
 * The format dialog prints it below the tiers. A row of the cart ($this->scalecontext "cart")
 * prints it as its hint, and when the items of the format count together - the hint stands once,
 * in the last row of the format - with the name of the format in front.
 *
 * While the cart has none of the format the format dialog keeps the room of the sentence the first
 * item will bring: the progress of one item, invisible and hidden from a screen reader
 * (eg-scale__progress--empty, aria-hidden), so the formats below do not move down when the first
 * item goes into the cart (the maintainer's answer 78; until then they moved by 39 px). The cart
 * has no row of a format without items and needs no room.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var ScalePriceState $this->scalestate
 */
$eventgallery_state = $this->scalestate;
$eventgallery_inCart = ($this->scalecontext ?? 'dialog') === 'cart';
$eventgallery_named = $eventgallery_inCart && $eventgallery_state->countsWholeFormat();
$eventgallery_status = ScalePriceWords::status($eventgallery_state);
$eventgallery_empty = false;
if ($eventgallery_status === null && !$eventgallery_inCart) {
    $eventgallery_state = ScalePriceState::forQuantity($eventgallery_state->getImageType(), 1);
    $eventgallery_status = ScalePriceWords::status($eventgallery_state);
    $eventgallery_empty = true;
}
if ($eventgallery_status === null) {
    return;
}
?>
<div class="eg-scale__progress<?php echo esc_attr($eventgallery_empty ? ' eg-scale__progress--empty' : '') ?>"<?php IF ($eventgallery_empty): ?> aria-hidden="true"<?php ENDIF; ?>>
    <p class="eg-scale__status"><?php IF ($eventgallery_named): ?><strong class="eg-scale__format"><?php echo esc_html($eventgallery_state->getImageType()->getDisplayName()) ?></strong> &middot; <?php ENDIF; ?><span class="eg-scale__count"><?php echo esc_html($eventgallery_status['count']) ?></span> <?php IF ($eventgallery_status['package']): ?><?php echo esc_html($eventgallery_status['split']) ?> = <strong class="eg-scale__total"><?php echo esc_html($eventgallery_status['total']) ?></strong><?php IF ($eventgallery_status['saving'] !== ''): ?> <span class="eg-scale__saving">(<?php echo esc_html($eventgallery_status['saving']) ?>)</span><?php ENDIF; ?><?php ELSE: ?><?php FOREACH ($eventgallery_status['pieces'] as $eventgallery_position => $eventgallery_piece): ?><?php IF ($eventgallery_position > 0): ?><strong><?php echo esc_html($eventgallery_status['missing']) ?></strong><?php ENDIF; ?><?php echo esc_html($eventgallery_piece) ?><?php ENDFOREACH; ?><?php ENDIF; ?></p>
    <?php IF (!$eventgallery_state->isPackage()): ?>
        <span class="eg-scale__bar" aria-hidden="true"><span class="eg-scale__fill" style="--eg-scale-progress: <?php echo esc_attr(round($eventgallery_state->getProgress() * 100, 1)) ?>%"></span></span>
    <?php ENDIF; ?>
</div>
