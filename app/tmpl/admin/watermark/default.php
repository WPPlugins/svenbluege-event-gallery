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
 * The form of a watermark. Main column: Basics (name, description, image) and Placement (position,
 * size, the distances, opacity, the threshold - the fields of a size only while they apply).
 * Right column: the preview on a landscape and a portrait sample (watermark/preview), which
 * media/backend/js/WatermarkPreview.js renders again from the fields while they change, and
 * Publishing. See documentation_internal/concepts/watermarks.md, "The form".
 *
 * On the view context of the backend: the cards and the record lines as snippets, the fields
 * printed by the platform, the token behind its control (concepts/output-contract.md).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Watermark\HtmlView $this
 */

$eventgallery_id = (int)($this->item->id ?? 0);

?>

<form class="form-validate eg-watermark-page" action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&layout=edit&id=' . $eventgallery_id)); ?>" method="POST" name="adminForm" id="adminForm">

    <div class="eg-form-layout">
        <div class="eg-form-layout__main">
            <?php $this->show('form/card', [
                'id' => 'eg-watermark-basics',
                'form' => $this->form,
                'fieldset' => 'basics',
            ]); ?>
            <?php $this->show('form/card', [
                'id' => 'eg-watermark-placement',
                'form' => $this->form,
                'fieldset' => 'placement',
            ]); ?>
        </div>

        <div class="eg-form-layout__side">
            <?php // the preview card: the two samples (watermark/preview) below its heading ?>
            <?php $this->show('form/card', [
                'id' => 'eg-watermark-preview',
                'title' => $this->t('COM_EVENTGALLERY_WATERMARK_CARD_PREVIEW'),
                'after' => ['watermark/preview'],
            ]); ?>

            <?php $this->show('form/card', [
                'id' => 'eg-watermark-publishing',
                'form' => $this->form,
                'fieldset' => 'publishing',
                'after' => ['form/record', ['id' => $eventgallery_id]],
            ]); ?>
        </div>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="option" value="com_eventgallery" />
    <input type="hidden" name="id" value="<?php echo esc_attr($eventgallery_id); ?>" />
    <input type="hidden" name="task" value="" />
</form>
