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
 * The list for the photo lab in the technical details of the order page (order/default.php): one
 * line per image line item, separated by tabs (Order\OrderPageData), with a button which copies
 * it. The copy button is media/backend/js/CopyText.js.
 *
 *   $this->show('order/lablist', ['lablist' => $page['lablist']]);   // Order\OrderPageData::of()
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */
?>
<div class="eg-order-lablist">
    <div class="eg-order-lablist__header">
        <h3><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_LABLIST')); ?></h3>
        <span class="eg-order-lablist__desc"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_LABLIST_DESC')); ?></span>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-eg-copy-target="eg-order-lablist"
                data-eg-copy-done="<?php echo esc_attr($this->t('COM_EVENTGALLERY_ORDER_COPIED')); ?>">
            <span class="icon-copy" aria-hidden="true"></span>
            <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_COPY')); ?>
        </button>
    </div>
    <pre id="eg-order-lablist"><?php echo esc_html($values['lablist']); ?></pre>
</div>
