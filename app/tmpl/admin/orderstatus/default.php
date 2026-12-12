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
 * The form of an order status. Main column: Basics - the type, the internal name (both fixed for a
 * status Event Gallery sets itself), the display name, the description and the colour. Right
 * column: how the order screens show it, a dot in its colour and the display name, which
 * media/backend/js/OrderStatusForm.js keeps up with the fields; whether a new order starts with it
 * (the default), with the button which makes it the default through a small form of its own; the
 * ID. See documentation_internal/concepts/order-screens.md, "The form of an order status".
 *
 * On the view context of the backend: the cards as snippets, the System line of a system status
 * (orderstatus/system) and the right column (orderstatus/preview) as snippets of their own, the
 * fields printed by the platform, the token behind its control (concepts/output-contract.md).
 * "Make this the default" posts a small form after the page form (orderstatus/makedefault).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Orderstatus\HtmlView $this
 */

$eventgallery_id = (int)($this->item->id ?? 0);
$eventgallery_makeDefaultForm = 'eg-orderstatus-make-default';

?>

<form class="form-validate eg-orderstatus-page" action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&layout=edit&id=' . $eventgallery_id)); ?>" method="POST" name="adminForm" id="adminForm">

    <div class="eg-form-layout">
        <div class="eg-form-layout__main">
            <?php $this->show('form/card', [
                'id' => 'eg-orderstatus-basics',
                'form' => $this->form,
                'fieldset' => 'basics',
                'meta' => $this->systemManaged ? ['orderstatus/system'] : null,
            ]); ?>
        </div>

        <div class="eg-form-layout__side">
            <?php // the dot, the name, the default and the ID (orderstatus/preview) ?>
            <?php $this->show('form/card', [
                'id' => 'eg-orderstatus-preview',
                'title' => $this->t('COM_EVENTGALLERY_ORDERSTATUS_CARD_PREVIEW'),
                'after' => ['orderstatus/preview', ['form' => $eventgallery_makeDefaultForm, 'id' => $eventgallery_id]],
            ]); ?>
        </div>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="option" value="com_eventgallery" />
    <input type="hidden" name="id" value="<?php echo esc_attr($eventgallery_id); ?>" />
    <input type="hidden" name="task" value="" />
</form>

<?php if ($this->canBecomeDefault): ?>
    <?php // a form of its own: the page form must not post the fields to the list task; back to this page afterwards ?>
    <?php $this->show('orderstatus/makedefault', ['form' => $eventgallery_makeDefaultForm, 'id' => $eventgallery_id]); ?>
<?php endif; ?>
