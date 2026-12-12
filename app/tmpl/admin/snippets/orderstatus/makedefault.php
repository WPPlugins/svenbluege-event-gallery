<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The small form of "Make this the default", after the page form of the form of an order status:
 * the page form must not post the fields of the status to the task of the list. It posts
 * orderstatuses.default with the status and the token to the address of the form screen: WordPress
 * knows the form of the page by it, Joomla routes by the task and goes back to the page by `return`
 * ($this->returnToForm, empty where the platform reads none). See
 * documentation_internal/concepts/order-screens.md, "The form of an order status".
 *
 *   $this->show('orderstatus/makedefault', ['form' => 'eg-orderstatus-make-default', 'id' => $id]);
 *
 * The white space around the form is the one the page printed when the form was a part of the
 * template, so the page is the same bytes (OrderStatusScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Orderstatus\HtmlView $this
 * @var array $values
 */
?>
<form id="<?php echo esc_attr((string)($values['form'] ?? '')); ?>" action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=orderstatus&layout=edit&id=' . (int)($values['id'] ?? 0))); ?>" method="post" hidden>
        <input type="hidden" name="task" value="orderstatuses.default" />
        <input type="hidden" name="cid[]" value="<?php echo esc_attr((int)($values['id'] ?? 0)); ?>" />
        <?php if ($this->returnToForm !== ''): ?><input type="hidden" name="return" value="<?php echo esc_attr($this->returnToForm); ?>" />
<?php endif; ?>
        <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    </form>
