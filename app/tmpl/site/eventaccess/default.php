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
 * The event access page: the heading of the menu item, the instructions of the photographer
 * or the generic sentence, and one eg-card with the password field, the captcha when the
 * options ask for one, and the button.
 *
 * The page keeps the output contract (concepts/output-contract.md) and names no platform. The
 * password input is rendered by hand: Joomla's password field drags the password rules of
 * com_users along, which demand a minimum length event passwords rarely have. What the
 * platform brings to the form the page asks about first ($this->offers()): the captcha, a
 * field of the form of Joomla (form/captcha, which leaves out the password field the form
 * declares), and the hidden field of the form token (form/token).
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var string $this->formaction where the form is sent
 */

// The photographer can replace the generic sentence with their own instructions, for example where
// the password came from or whom to ask for it.
$eventgallery_ls = new Localizablestring($this->config->getEventaccess()->getInstructions());
$eventgallery_instructions = $this->prepared($eventgallery_ls->get(), 'com_eventgallery.eventaccess');
?>

<div class="eventgallery-eventaccess">

    <?php IF ($this->config->getMenuItem()->doShowPageHeading()) : ?>
        <div class="eg-page-head">
            <h1 class="eg-title page-title"><?php echo esc_html($this->config->getMenuItem()->getPageHeading()); ?></h1>
        </div>
    <?php ENDIF; ?>

    <?php IF (!empty(trim($eventgallery_instructions))): ?>
        <div class="eg-eventaccess-instructions"><?php echo wp_kses_post($eventgallery_instructions); ?></div>
    <?php ELSE: ?>
        <p class="eg-eventaccess-description"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTACCESS_DESCRIPTION')); ?></p>
    <?php ENDIF; ?>

    <div class="eg-card eg-access-card eg-eventaccess-card">
        <form action="<?php echo esc_url($this->formaction); ?>" method="post" class="form-validate eg-form">
            <div class="eg-card__body">
                <div class="eg-field eg-field--required">
                    <label class="eg-field__label" for="password">
                        <?php echo esc_html($this->t('COM_EVENTGALLERY_PASSWORD_FORM_PASSWORD_LABEL')); ?>
                    </label>
                    <div class="eg-field__control">
                        <input type="password" id="password"
                               name="password" class="eg-input"
                               maxlength="250" required autocomplete="off"
                               data-validation-text="<?php echo esc_attr($this->t('COM_EVENTGALLERY_EVENTACCESS_PASSWORD_REQUIRED')); ?>">
                    </div>
                </div>

                <?php IF ($this->offers('captcha')) { $this->show('form/captcha', ['fieldset' => 'eventaccess', 'without' => 'password']); } ?>

                <div class="eg-form__actions">
                    <input class="eg-btn eg-btn--primary validate" type="submit" name="submit"
                           value="<?php echo esc_attr($this->t('COM_EVENTGALLERY_EVENTACCESS_SUBMIT')); ?>">
                </div>

                <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
            </div>
        </form>
    </div>
</div>
