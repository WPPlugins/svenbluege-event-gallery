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
 * The password page of an event, built like the event access page (eventaccess/default.php):
 * the name of the event as the heading of the page (in the tag of the option "Event Headline",
 * like the event page), the sentence which asks for the password and the hint of the
 * photographer, then one eg-card with the password field, the captcha when the options ask
 * for one, and the button. The password input is printed by hand (see forms/password.xml).
 * Until 7.0.0 the page had no heading, the field was not required and the button said
 * "Submit" (PAGE-1).
 *
 * The page keeps the output contract (concepts/output-contract.md) and names no platform:
 * - the captcha is a field of the form of Joomla, which the snippet form/captcha prints where
 *   the platform has one (it is asked first, below);
 * - the form carries no token, as ever: it is sent to the page of the event, and the password
 *   itself is what a request has to know;
 * - the password a wrong try or a link left in the field comes back as it was typed
 *   (Attributes::typed()).
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder $this->folder the event
 * @var string $this->formaction where the form is sent: the page of the event
 * @var string $this->password what the field holds already
 */

// the sentence names the event, whose name is a text of an editor: the name is printed where
// the translation has its placeholder (%s) and not into the sentence as markup
$eventgallery_sentence = preg_split('~%(?:1\$)?s~', $this->t('COM_EVENTGALLERY_PASSWORD_ENTER_PASSWORD'), 2);
?>

<div class="event-password">
    <div class="eg-page-head">
        <?php $this->show('event/inc/heading', ['text' => $this->folder->getDisplayName(), 'class' => 'eg-title page-title displayname']); ?>
    </div>

    <div class="eg-eventaccess-description">
        <p class="password-label"><?php echo esc_html($eventgallery_sentence[0]); ?><?php IF (isset($eventgallery_sentence[1])): ?><?php echo wp_kses_post($this->folder->getDisplayName()); ?><?php echo esc_html($eventgallery_sentence[1]); ?><?php ENDIF ?></p>
        <?php IF (!empty($this->folder->getPasswordHint())): ?>
            <p class="password-hint eg-muted">
                <strong><?php echo esc_html($this->t('COM_EVENTGALLERY_PASSWORD_PASSWORDHINT')) ?></strong>
                <span class="password-hint-text"><?php echo wp_kses_post($this->folder->getPasswordHint()); ?></span>
            </p>
        <?php ENDIF; ?>
    </div>

    <div class="eg-card eg-access-card">
        <form action="<?php echo esc_url($this->formaction); ?>" method="POST" class="eg-form">
            <div class="eg-card__body">
                <div class="eg-field eg-field--required">
                    <label class="eg-field__label" for="password"><?php echo esc_html($this->t('COM_EVENTGALLERY_PASSWORD_FORM_PASSWORD_LABEL')) ?></label>
                    <div class="eg-field__control">
                        <input type="password" id="password" name="password" class="eg-input" autocomplete="off"
                               maxlength="250" required
                               value="<?php echo esc_attr(Attributes::typed($this->password)); ?>">
                    </div>
                </div>

                <?php IF ($this->offers('captcha')) { $this->show('form/captcha', ['fieldset' => 'password']); } ?>

                <div class="eg-form__actions">
                    <input class="eg-btn eg-btn--primary" type="submit" name="submit"
                           value="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PASSWORD_FORM_SUBMIT')) ?>">
                </div>
            </div>
        </form>
    </div>
</div>
