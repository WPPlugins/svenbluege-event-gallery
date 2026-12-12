<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Helper\ScalePriceWords;
use Svenbluege\Component\Eventgallery\Site\Library\ImageType;
use Svenbluege\Component\Eventgallery\Site\Library\Pricing\ScalePriceState;

defined('ABSPATH') || exit;

/**
 * The tiers of the scale prices ($this->scalestate):
 *
 * - a price per item which drops: one tile per tier (eg-scale__tier) with the range ("1–9",
 *   "from 50"), the price per item and the saving against the price of the format;
 * - packages: one row per package (eg-scale__pack) with the name and the price of the whole
 *   package, the price per item and the saving; the single package adds the price of every
 *   further item (eg-scale__further).
 *
 * The tiers the cart uses carry aria-current="true" (marked; nothing while the cart has none
 * of the format). Until 7.0.0 a grey table with the quantities and the prices per item; its
 * single package column "Package Price" showed the price per item.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var ScalePriceState $this->scalestate
 */
$eventgallery_state = $this->scalestate;
$eventgallery_inCart = $eventgallery_state->getQuantity() > 0;
?>
<?php IF ($eventgallery_state->isPackage()): ?>
    <ul class="eg-scale__packs" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SCALEPRICE_PACKAGES')) ?>">
        <?php FOREACH ($eventgallery_state->getTiers() as $eventgallery_tier): ?>
            <li class="eg-scale__pack"<?php IF ($eventgallery_inCart && $eventgallery_tier->isActive()): ?> aria-current="true"<?php ENDIF; ?>>
                <span class="eg-scale__pack-name"><strong><?php echo esc_html(ScalePriceWords::range($eventgallery_tier, true)) ?></strong> &middot; <?php echo esc_html($eventgallery_tier->getPackagePrice()) ?></span>
                <span class="eg-scale__pack-unit"><?php echo esc_html(ScalePriceWords::perItem($eventgallery_tier->getPrice())) ?>
                    <?php IF (ScalePriceWords::saving($eventgallery_tier) !== ''): ?><span class="eg-scale__saving"><?php echo esc_html(ScalePriceWords::saving($eventgallery_tier)) ?></span><?php ENDIF; ?></span>
            </li>
        <?php ENDFOREACH; ?>
    </ul>
    <?php IF ($eventgallery_state->getType() === ImageType::SCALEPRICE_TYPE_SINGLEPACKAGE): ?>
        <p class="eg-scale__further"><?php echo esc_html($this->t('COM_EVENTGALLERY_SCALEPRICE_FURTHER', (string) $eventgallery_state->getSinglePrice())) ?></p>
    <?php ENDIF; ?>
<?php ELSE: ?>
    <ul class="eg-scale__tiers" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SCALEPRICE_TIERS')) ?>">
        <?php FOREACH ($eventgallery_state->getTiers() as $eventgallery_tier): ?>
            <li class="eg-scale__tier"<?php IF ($eventgallery_inCart && $eventgallery_tier->isActive()): ?> aria-current="true"<?php ENDIF; ?>>
                <span class="eg-scale__qty"><?php echo esc_html(ScalePriceWords::range($eventgallery_tier)) ?></span>
                <span class="eg-scale__price"><?php echo esc_html($eventgallery_tier->getPrice()) ?></span>
                <span class="eg-scale__saving"><?php echo esc_html(ScalePriceWords::saving($eventgallery_tier)) ?></span>
            </li>
        <?php ENDFOREACH; ?>
    </ul>
<?php ENDIF; ?>
