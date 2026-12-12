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
 * GDPR: the form of the export - the email address with its label, one button which says what it
 * does - and a card which says where the data of a buyer is deleted, with links. A user who may not
 * export ($this->canExport) gets a note in place of the form.
 *
 * On the view context of the backend, shared with the WordPress plugin: every value through its
 * context, the token as a snippet. The card links the places the platform offers; the users are
 * always there (the user manager of the platform). See documentation_internal/concepts/gdpr.md.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var bool $this->canExport the user may export
 * @var string $this->email the entry of the last export, to correct a typo
 */

// the language key, the address and whether the platform offers the area (each word written out)
$eventgallery_places = array_filter([
    ['COM_EVENTGALLERY_GDPR_DELETE_USERS', 'index.php?option=com_users&view=users', true],
    ['COM_EVENTGALLERY_GDPR_DELETE_ORDERS', 'index.php?option=com_eventgallery&view=orders', $this->offers('orders')],
    ['COM_EVENTGALLERY_GDPR_DELETE_CARTS', 'index.php?option=com_eventgallery&view=eventgallery', $this->offers('cleanup')],
    ['COM_EVENTGALLERY_GDPR_DELETE_REPORTS', 'index.php?option=com_eventgallery&view=messages', $this->offers('messages')],
    ['COM_EVENTGALLERY_GDPR_DELETE_DOWNLOADS', 'index.php?option=com_eventgallery&view=downloadlog', $this->offers('downloadlog')],
], static fn (array $eventgallery_place): bool => $eventgallery_place[2]);

?>
<div id="j-main-container" class="j-main-container eg-gdpr">
    <?php if (!$this->canExport): ?>
    <section class="card mb-3" aria-labelledby="eg-gdpr-export-heading">
        <div class="card-header eg-form-card__header">
            <h2 id="eg-gdpr-export-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_GDPR_EXPORT_HEADING')); ?></h2>
        </div>
        <div class="card-body">
            <div class="alert alert-info eg-list-alert mb-0" data-eg-gdpr-not-permitted>
                <span class="icon-lock" aria-hidden="true"></span>
                <span><?php echo esc_html($this->t('COM_EVENTGALLERY_GDPR_EXPORT_NOT_PERMITTED')); ?></span>
            </div>
        </div>
    </section>
    <?php else: ?>
    <form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=gdpr')); ?>" method="post" name="adminForm" id="adminForm">
        <section class="card mb-3" aria-labelledby="eg-gdpr-export-heading">
            <div class="card-header eg-form-card__header">
                <h2 id="eg-gdpr-export-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_GDPR_EXPORT_HEADING')); ?></h2>
                <p class="eg-form-card__intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_GDPR_DESC')); ?></p>
            </div>
            <div class="card-body">
                <div class="eg-gdpr__form">
                    <div class="eg-gdpr__field">
                        <label class="form-label" for="eg-gdpr-email"><?php echo esc_html($this->t('COM_EVENTGALLERY_GDPR_EMAIL_LABEL')); ?></label>
                        <input type="email" class="form-control" id="eg-gdpr-email" name="email" required autocomplete="off"
                               value="<?php echo esc_attr($this->email); ?>" aria-describedby="eg-gdpr-email-help">
                        <div class="form-text" id="eg-gdpr-email-help"><?php echo esc_html($this->t('COM_EVENTGALLERY_GDPR_EMAIL_HELP')); ?></div>
                    </div>
                    <button type="submit" class="btn btn-primary eg-gdpr__submit" data-eg-gdpr-export>
                        <span class="icon-download" aria-hidden="true"></span>
                        <?php echo esc_html($this->t('COM_EVENTGALLERY_GDPR_EXPORT_BUTTON')); ?>
                    </button>
                </div>
            </div>
        </section>
        <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
        <input type="hidden" name="task" value="gdpr.export">
    </form>
    <?php endif; ?>

    <section class="card" aria-labelledby="eg-gdpr-delete-heading">
        <div class="card-header eg-form-card__header">
            <h2 id="eg-gdpr-delete-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_GDPR_DELETE_HEADING')); ?></h2>
            <p class="eg-form-card__intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_GDPR_DELETE_DESC')); ?></p>
        </div>
        <div class="card-body">
            <ul class="eg-gdpr__places" data-eg-gdpr-places>
                <?php foreach ($eventgallery_places as [$eventgallery_key, $eventgallery_link]): ?>
                    <li><?php echo wp_kses_post($this->t($eventgallery_key, $this->url($eventgallery_link))); ?></li>
                <?php endforeach; ?>
            </ul>
            <p class="mb-0"><?php echo esc_html($this->t('COM_EVENTGALLERY_GDPR_DELETE_LOGS')); ?></p>
        </div>
    </section>
</div>
