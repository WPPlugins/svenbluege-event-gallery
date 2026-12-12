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
 * The inline editor of the image list: title and caption (with the language switcher), the format
 * set, "Show in the image list" and - while the event is in manual order and the list is not
 * searched or filtered - the Position, which moves the image across the pages of the list. Loaded
 * into a row below the image by media/backend/js/FileList.js. After a failed save the platform
 * answers with this form again, with the reason above it. See
 * documentation_internal/concepts/image-screens.md, "The inline editor".
 *
 * On the view context of the backend, on Joomla and in the WordPress plugin: every value through
 * its context, the fields printed by the platform (concepts/output-contract.md). The view hands
 * over the form (the title on one line, File\FileScreenData::forTheInlineEditor()), the item, the
 * Position ($position, FileScreenData::prepareForm()), the messages of a failed save ($messages:
 * type => sentences, plain text) and the name of the field of the form token the script posts
 * ($tokenName; '' where the platform takes the token in a header of the request, which the wrapper
 * of the page names).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

$eventgallery_form = $this->form;
$eventgallery_id = (int)$this->item->id;

?>
<?php foreach ($this->messages as $eventgallery_type => $eventgallery_messages): ?>
    <?php foreach ($eventgallery_messages as $eventgallery_message): ?>
        <div class="<?php echo esc_attr('alert alert-' . $eventgallery_type); ?>" role="alert"><?php echo esc_html($eventgallery_message); ?></div>
    <?php endforeach; ?>
<?php endforeach; ?>
<div class="eg-files-quickedit" data-eg-file-quickedit-form data-eg-file="<?php echo esc_attr($eventgallery_id); ?>"
     data-eg-file-token="<?php echo esc_attr($this->tokenName); ?>"
     data-action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&format=raw&layout=edit&id=' . $eventgallery_id, false)); ?>">

    <div class="eg-files-quickedit__fields">
        <div class="eg-files-quickedit__texts">
            <?php $this->showField($eventgallery_form, 'title'); ?>
            <?php $this->showField($eventgallery_form, 'caption'); ?>
        </div>
        <div class="eg-files-quickedit__more">
            <?php $this->showField($eventgallery_form, 'imagetypesetid'); ?>
            <?php $this->showField($eventgallery_form, 'ismainimageonly'); ?>
            <?php if ($this->position['show']): ?>
                <?php // reordering is a desktop task: no Position below md ?>
                <?php $this->showField($eventgallery_form, 'position', ['class' => 'd-none d-md-block eg-files-quickedit__position']); ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="eg-files-quickedit__actions">
        <button type="button" class="btn btn-success" data-eg-file-quickedit-save>
            <span class="icon-check" aria-hidden="true"></span>
            <?php echo esc_html($this->t('JAPPLY')); ?>
        </button>
        <button type="button" class="btn btn-secondary" data-eg-file-quickedit-cancel>
            <?php echo esc_html($this->t('JCANCEL')); ?>
        </button>
        <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=file.edit&id=' . $eventgallery_id)); ?>" data-eg-file-quickedit-page><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_QUICKEDIT_OPEN_PAGE')); ?></a>
    </div>

    <?php // The editor sits inside the form of the list. It carries no field "task", no token and no
    // "tmpl" of its own - a second "task" would break every task of the list; the script adds them
    // to the request of the save. ?>
    <?php $this->showControl($eventgallery_form->getField('id')); ?>
</div>
