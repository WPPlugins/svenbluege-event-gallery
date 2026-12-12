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
 * One field of a frontend form as an eg-field: the label above, the control, the help of the
 * field below (components/field.less). The small forms print their fields through it: the
 * password page, the event access page, the report and the share-by-mail form, the tracking
 * of an order and its sign-in form, and the checkout (checkout/change_address), which also
 * knows the rows of two fields and the error of a field.
 *
 * Two fields marked eg-group-open / eg-group-close in the form XML share one row. A field the
 * last save refused ($this->fieldErrors, CheckoutController::saveChanges()) says what is wrong
 * below its control (<id>-error), and the control carries aria-invalid and names the error in
 * aria-describedby (FieldMarkup::withError()); checkout/change_errors.js moves the focus to the
 * first of them. A page which sets no $this->fieldErrors has no errors.
 *
 * The control is what the form field prints with the classes of its XML (eg-input,
 * eg-textarea, the captcha of the platform). A field of the type text or password - the login
 * form of the platform - is printed by hand, since the layouts of that type hard-code
 * form-control.
 *
 * Set 'field' to the form field and 'inline' to true for the label in a column next to the
 * control (eg-field--inline).
 *
 * The snippet keeps the output contract (concepts/output-contract.md, "The control of a form
 * field"). The control is markup the form engine of the platform made, and the snippet hands
 * the field to the platform, which prints its control ($this->showControl()) - never the markup
 * as a string. A value somebody typed comes back as it was typed (Attributes::typed()).
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var object $field a field of a form of the platform (Form\Field of the engine, or the field of the CMS)
 */
$eventgallery_field = $this->field;
$eventgallery_inline = !empty($this->inline);
$eventgallery_description = $eventgallery_field->description ? $this->t($eventgallery_field->description) : '';
$eventgallery_isSelect = in_array($eventgallery_field->type, ['countries', 'states', 'list'], true);
$eventgallery_byHand = in_array(strtolower($eventgallery_field->type), ['text', 'password'], true);

$eventgallery_classes = 'eg-field';
if ($eventgallery_inline) {
    $eventgallery_classes .= ' eg-field--inline';
}
if ($eventgallery_field->required) {
    $eventgallery_classes .= ' eg-field--required';
}
$eventgallery_error = isset($this->fieldErrors[$eventgallery_field->fieldname]) ? $this->fieldErrors[$eventgallery_field->fieldname] : null;
$eventgallery_errorId = $eventgallery_field->id . '-error';
if ($eventgallery_error !== null) {
    $eventgallery_classes .= ' is-invalid';
}
$eventgallery_fieldClasses = (string) $eventgallery_field->getAttribute('class');
?>

<?php IF ($eventgallery_field->hidden): ?>
    <?php $this->showControl($eventgallery_field); ?>
<?php ELSE: ?>
    <?php IF (strpos($eventgallery_fieldClasses, 'eg-group-open') !== false): ?>
    <div class="eg-field-row">
    <?php ENDIF; ?>
    <div class="<?php echo esc_attr($eventgallery_classes) ?>">
        <label class="eg-field__label" for="<?php echo esc_attr($eventgallery_field->id) ?>"><?php echo esc_html($this->t($eventgallery_field->getAttribute('label'))) ?></label>
        <div class="eg-field__control<?php echo esc_attr($eventgallery_isSelect ? ' eg-select-wrap' : '') ?>">
            <?php IF ($eventgallery_byHand): ?>
                <input type="<?php echo esc_attr(strtolower($eventgallery_field->type) === 'password' ? 'password' : 'text') ?>"
                       name="<?php echo esc_attr($eventgallery_field->name) ?>" id="<?php echo esc_attr($eventgallery_field->id) ?>"
                       class="eg-input <?php echo esc_attr((string) $eventgallery_field->getAttribute('class')) ?>"
                       value="<?php echo esc_attr(Attributes::typed((string) $eventgallery_field->value)) ?>"
                       <?php IF ($eventgallery_field->getAttribute('autocomplete')): ?>autocomplete="<?php echo esc_attr($eventgallery_field->getAttribute('autocomplete')) ?>"<?php ENDIF ?>
                       <?php IF ($eventgallery_field->required): ?>required aria-required="true"<?php ENDIF ?>
                       <?php IF (!empty($eventgallery_description)): ?>aria-describedby="<?php echo esc_attr($eventgallery_field->id . '-desc') ?>"<?php ENDIF ?>>
            <?php ELSE: ?>
                <?php $this->showControl($eventgallery_field, $eventgallery_error !== null ? $eventgallery_errorId : null); ?>
            <?php ENDIF; ?>
        </div>
        <?php IF (!empty($eventgallery_description)): ?>
            <div class="eg-field__hint" id="<?php echo esc_attr($eventgallery_field->id . '-desc') ?>"><?php echo esc_html($eventgallery_description) ?></div>
        <?php ENDIF; ?>
        <?php IF ($eventgallery_error !== null): ?>
            <p class="eg-field__error" id="<?php echo esc_attr($eventgallery_errorId) ?>"><?php $this->showIcon('alert', 'eg-icon--sm'); ?> <span><?php echo esc_html($eventgallery_error) ?></span></p>
        <?php ENDIF; ?>
    </div>
    <?php IF (strpos($eventgallery_fieldClasses, 'eg-group-close') !== false): ?>
    </div>
    <?php ENDIF; ?>
<?php ENDIF; ?>
