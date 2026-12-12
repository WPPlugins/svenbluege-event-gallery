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
 * The page of one format group. Main column: Basics, whose header says what a group is. Right
 * column (from lg, below lg under the main column): "Formats in this group" and "How buyers see
 * it" - the tabs of the format dialog of the first published set which shows the group, the
 * description of its tab and its heading in the cart. No Publishing card: a group has no
 * published state. See documentation_internal/concepts/format-screens.md, "The format group page".
 *
 * On the view context of the backend: the cards as snippets, the parts of a card which are no
 * fieldset as snippets of their own (imagetypegroup/count, imagetypegroup/formats,
 * imagetypegroup/preview), the fields printed by the platform, the token behind its control
 * (concepts/output-contract.md).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetypegroup\HtmlView $this
 */

$eventgallery_id = (int)($this->item->id ?? 0);

?>

<form class="form-validate eg-formatgroup-page" action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&layout=edit&id=' . $eventgallery_id)); ?>" method="POST" name="adminForm" id="adminForm">

    <div class="eg-form-layout">
        <div class="eg-form-layout__main">
            <?php $this->show('form/card', [
                'id' => 'eg-formatgroup-basics',
                'form' => $this->form,
                'fieldset' => 'basics',
                'intro' => 'COM_EVENTGALLERY_IMAGETYPEGROUP_CARD_BASICS_INTRO',
            ]); ?>
        </div>

        <div class="eg-form-layout__side">
            <?php // the formats of the group (imagetypegroup/formats), their number in the header (imagetypegroup/count) ?>
            <?php $this->show('form/card', [
                'id' => 'eg-formatgroup-formats',
                'title' => $this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_CARD_FORMATS'),
                'meta' => $this->isNew ? null : ['imagetypegroup/count'],
                'after' => ['imagetypegroup/formats'],
            ]); ?>

            <?php // how buyers see the group (imagetypegroup/preview) ?>
            <?php $this->show('form/card', [
                'id' => 'eg-formatgroup-preview',
                'title' => $this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_CARD_PREVIEW'),
                'after' => ['imagetypegroup/preview'],
            ]); ?>
        </div>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="option" value="com_eventgallery" />
    <input type="hidden" name="id" value="<?php echo esc_attr($eventgallery_id); ?>" />
    <input type="hidden" name="task" value="" />
</form>
