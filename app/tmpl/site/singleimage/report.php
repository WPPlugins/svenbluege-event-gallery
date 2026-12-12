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
 * The form to report an image: the page head with the heading of the page, an eg-card with
 * the thumbnail, the fields as eg-field--inline (the label in a column from a 36rem
 * container; the help of a field below it, linked by aria-describedby), the data privacy
 * consent as an eg-consent, and the actions: the way back to the image in the gallery and
 * the button. After sending, the page comes back with the message of the site and the way
 * back. Until 7.0.0 the help of the fields reached no input and the page had no way back
 * (SHR-11).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $image
 */

$eventgallery_image = $this->model->file;
// the way back: the page of the image in the gallery, at the image
$eventgallery_backUrl = $this->url(\Svenbluege\Component\Eventgallery\Site\Library\Helper\Route::createImageRoute($eventgallery_image->getFolderName(), $eventgallery_image->getFileName(), $this->currentItemid)) . '#image';

// the data privacy checkbox is rendered by hand. The Joomla layout for a checkbox neither renders
// a validation message nor a checkbox someone can spot easily.
$eventgallery_privacyFieldName = 'accept_data_privacy';
$eventgallery_privacyField = $this->messageForm->getField($eventgallery_privacyFieldName);
?>

<div class="eg-report">

    <div class="eg-page-head">
        <h1 class="eg-title page-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_REPORT_HEADLINE')); ?></h1>
        <p class="eg-muted"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_REPORT_DESCRIPTION')); ?></p>
    </div>

    <div class="eg-card eg-mailform-card">
        <div class="eg-card__body">
            <p class="report-image"><?php $this->showThumbnail($eventgallery_image, ['box' => 100, 'loading' => 'eager']); ?></p>

            <form action="<?php echo esc_url($this->url("index.php?option=com_eventgallery&view=singleimage&task=saveReport&layout=report")) ?>"
                  method="post" class="form-validate eg-form">

                <fieldset class="userdata-fieldset eg-fieldset">
                    <?php $this->inline = true; ?>
                    <?php foreach ($this->messageForm->getFieldset() as $eventgallery_field): ?>
                        <?php if ($eventgallery_field->fieldname == $eventgallery_privacyFieldName) { continue; } ?>
                        <?php $this->field = $eventgallery_field; $this->show('form/field'); ?>
                    <?php endforeach; ?>

                    <?php if ($eventgallery_privacyField != null): ?>
                        <div class="eg-field eg-field--inline">
                            <div class="eg-field__control">
                                <label class="eg-consent" for="<?php echo esc_attr($eventgallery_privacyFieldName); ?>">
                                    <input type="checkbox" name="<?php echo esc_attr($eventgallery_privacyFieldName); ?>"
                                           id="<?php echo esc_attr($eventgallery_privacyFieldName); ?>"
                                           class="eg-check required" value="1" required
                                           data-validation-text="<?php echo esc_attr($this->t('COM_EVENTGALLERY_MESSAGES_ACCEPT_DATA_PRIVACY_REQUIRED')); ?>">
                                    <span class="eg-consent__text">
                                        <?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_ACCEPT_DATA_PRIVACY_LABEL')); ?>
                                        <span class="eg-consent__hint"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_ACCEPT_DATA_PRIVACY_DESC')); ?></span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>
                </fieldset>

                <div class="eg-form__actions">
                    <a class="eg-btn eg-btn--quiet" href="<?php echo esc_url($eventgallery_backUrl); ?>"><?php $this->showIcon('arrow-left', 'eg-icon--rtl-flip'); ?> <?php echo esc_html($this->t($eventgallery_image->isVideo() ? 'COM_EVENTGALLERY_SINGLEIMAGE_BACK_TO_VIDEO' : 'COM_EVENTGALLERY_SINGLEIMAGE_BACK_TO_IMAGE')); ?></a>
                    <input type="submit" class="validate eg-btn eg-btn--primary"
                           value="<?php echo esc_attr($this->t('COM_EVENTGALLERY_MESSAGES_SEND_REPORT')) ?>"/>
                </div>
                <input type="hidden" name="folder" value="<?php echo esc_attr(Attributes::typed($eventgallery_image->getFolderName())); ?>">
                <input type="hidden" name="file" value="<?php echo esc_attr(Attributes::typed($eventgallery_image->getFileName())); ?>">
                <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
            </form>
        </div>
    </div>
</div>
