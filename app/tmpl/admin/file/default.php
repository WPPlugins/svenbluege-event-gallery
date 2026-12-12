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
 * The form of one image on the form frame of the backend: the cards Texts (title and caption with
 * the language switcher) and Details (the image with its larger view, the event, Date taken, URL);
 * right column Publishing (Published, Main image, Show in the image list, and when the image was
 * created and changed) and Format Set. See documentation_internal/concepts/image-screens.md.
 *
 * On the view context of the backend, on Joomla and in the WordPress plugin: every value through
 * its context; the fields printed by the platform; the cards, the preview of the image and the
 * record lines as snippets (concepts/output-contract.md). The view hands over the form, the item,
 * the row of the image (File\FileScreenData::row()), its event ($event: id and name, or null), the
 * record lines ($record) and the page which opened the form ($returnPage, the base64 of its
 * address, or '').
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

$eventgallery_form = $this->form;
$eventgallery_id = (int)$this->item->id;
$eventgallery_event = $this->event;
$eventgallery_folderId = $eventgallery_event !== null ? (int)$eventgallery_event['id'] : 0;

?>
<form class="form-validate eg-file-form" action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&layout=edit&id=' . $eventgallery_id)); ?>" method="POST" name="adminForm" id="adminForm">

    <div class="eg-form-layout">
        <div class="eg-form-layout__main">
            <?php $this->show('form/card', [
                'id' => 'eg-file-texts',
                'form' => $eventgallery_form,
                'fieldset' => 'texts',
            ]); ?>

            <?php // the image, its file name and its event above the fields of the card ?>
            <?php $this->show('form/card', [
                'id' => 'eg-file-details',
                'form' => $eventgallery_form,
                'fieldset' => 'details',
                'before' => ['file/preview', ['row' => $this->row, 'event' => $eventgallery_event]],
            ]); ?>
        </div>

        <div class="eg-form-layout__side">
            <?php $this->show('form/card', [
                'id' => 'eg-file-publishing',
                'form' => $eventgallery_form,
                'fieldset' => 'publishing',
                'after' => ['form/record', $this->record + ['hook' => 'data-eg-file-record']],
            ]); ?>

            <?php $this->show('form/card', [
                'id' => 'eg-file-selling',
                'form' => $eventgallery_form,
                'fieldset' => 'selling',
            ]); ?>
        </div>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="option" value="com_eventgallery" />
    <input type="hidden" name="folderid" value="<?php echo esc_attr($eventgallery_folderId); ?>" />
    <?php // the page which opened the form, if it said so; FileController falls back to the image list ?>
    <input type="hidden" name="return" value="<?php echo esc_attr($this->returnPage); ?>" />
    <input type="hidden" name="task" value="" />
</form>
