<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\View\Attributes;

defined('ABSPATH') || exit;

/**
 * The customer of the order page (order/default.php): name, email, phone, the account of the
 * user, the newsletter consent, the tax id and the message of the buyer. The account is a link
 * where the platform gives the address of its form (`editUrl` of the users port), else a text.
 * Its label names Joomla's users where the platform has them (offers('users')), else "Account".
 * The message is printed as it was typed (Attributes::typed()), a line break of it as <br />.
 *
 *   $this->show('order/customer', ['customer' => $page['customer']]);   // Order\OrderPageData::of()
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */
$eventgallery_customer = $values['customer'];
$eventgallery_user = $eventgallery_customer['user'];

?>

<div class="basic-information eg-order-customer-card">
    <p class="eg-order-customer-card__name"><?php echo esc_html($eventgallery_customer['name']); ?></p>

    <?php if ($eventgallery_customer['email'] !== ''): ?>
        <a class="eg-order-customer-card__contact" href="<?php echo esc_url('mailto:' . $eventgallery_customer['email']); ?>"><?php echo esc_html($eventgallery_customer['email']); ?></a>
    <?php endif; ?>
    <?php if ($eventgallery_customer['phone'] !== ''): ?>
        <a class="eg-order-customer-card__contact" href="<?php echo esc_url('tel:' . $eventgallery_customer['phone']); ?>"><?php echo esc_html($eventgallery_customer['phone']); ?></a>
    <?php endif; ?>

    <dl class="eg-order-facts">
        <div>
            <dt><?php echo esc_html($this->t($this->offers('users') ? 'COM_EVENTGALLERY_ORDERS_USER' : 'COM_EVENTGALLERY_ORDER_CUSTOMER_ACCOUNT')); ?></dt>
            <dd>
                <?php if ($eventgallery_user !== null && $eventgallery_user['editUrl'] !== ''): ?>
                    <a href="<?php echo esc_url($eventgallery_user['editUrl']); ?>"><?php echo esc_html($eventgallery_user['username'] . ' (' . $eventgallery_user['email'] . ')'); ?></a>
                <?php elseif ($eventgallery_user !== null): ?>
                    <?php echo esc_html($eventgallery_user['username'] . ' (' . $eventgallery_user['email'] . ')'); ?>
                <?php else: ?>
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_CUSTOMER_GUEST')); ?>
                <?php endif; ?>
            </dd>
        </div>
        <div>
            <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_NEWSLETTER_OPTIN')); ?></dt>
            <dd><?php echo esc_html($eventgallery_customer['newsletter'] ? $this->t('JYES') : $this->t('JNO')); ?></dd>
        </div>
        <?php if ($eventgallery_customer['taxId'] !== ''): ?>
            <div>
                <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_USERDATA_TAXID_LABEL')); ?></dt>
                <dd><?php echo esc_html($eventgallery_customer['taxId']); ?></dd>
            </div>
        <?php endif; ?>
    </dl>

    <?php if ($eventgallery_customer['message'] !== ''): ?>
        <figure class="eg-order-message">
            <figcaption><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_USERDATA_MESSAGE_LABEL')); ?></figcaption>
            <blockquote><?php foreach (preg_split('/\r\n|\r|\n/', $eventgallery_customer['message']) as $eventgallery_line => $eventgallery_text): ?><?php if ($eventgallery_line > 0): ?><br />
<?php endif; ?><?php echo esc_html(Attributes::typed($eventgallery_text)); ?><?php endforeach; ?></blockquote>
        </figure>
    <?php endif; ?>
</div>
