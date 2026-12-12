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
 * The page of one format set. Main column: Basics and "Formats in this set" - the editor of
 * media/backend/js/FormatSetEditor.js, which replaces the two plain fields of the fieldset
 * "formats" and posts jform[imagetypes][] in the order it shows and jform[imagetypesdefault].
 * Right column (from lg, below lg under the main column): "How buyers see it", Publishing with the
 * default set, "Used by". See documentation_internal/concepts/format-screens.md,
 * "The format set page".
 *
 * On the view context of the backend: the cards as snippets, the parts of a card which are no
 * fieldset as snippets of their own (imagetypeset/formats, imagetypeset/preview,
 * imagetypeset/publishing, imagetypeset/usedby), the fields printed by the platform, the token
 * behind its control (concepts/output-contract.md). "Make this the default set" posts a small form
 * after the page form (imagetypeset/makedefault).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetypeset\HtmlView $this
 */

$eventgallery_id = (int)($this->item->id ?? 0);
$eventgallery_makeDefaultForm = 'eg-formatset-make-default';

?>

<form class="form-validate eg-formatset-page" action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&layout=edit&id=' . $eventgallery_id)); ?>" method="POST" name="adminForm" id="adminForm">

    <div class="eg-form-layout">
        <div class="eg-form-layout__main">

            <?php $this->show('form/card', [
                'id' => 'eg-formatset-basics',
                'form' => $this->form,
                'fieldset' => 'basics',
            ]); ?>

            <?php // the summary in the header of the card (imagetypeset/formats, part summary) ?>

            <?php // what the editor starts from (imagetypeset/formats, part editor) ?>

            <?php // without JavaScript the plain fields of the fieldset stay; the editor removes them ?>
            <?php $this->show('form/card', [
                'id' => 'eg-formatset-formats',
                'class' => 'eg-formatset-card',
                'title' => $this->t('COM_EVENTGALLERY_IMAGETYPESET_CARD_FORMATS'),
                'form' => $this->form,
                'before' => ['imagetypeset/formats', ['part' => 'plain']],
                'meta' => ['imagetypeset/formats', ['part' => 'summary']],
                'after' => ['imagetypeset/formats', ['part' => 'editor']],
            ]); ?>
        </div>

        <div class="eg-form-layout__side">
            <?php // how buyers see the set (imagetypeset/preview) ?>
            <?php $this->show('form/card', [
                'id' => 'eg-formatset-preview',
                'title' => $this->t('COM_EVENTGALLERY_IMAGETYPESET_CARD_PREVIEW'),
                'after' => ['imagetypeset/preview'],
            ]); ?>

            <?php // the default set and the note (imagetypeset/publishing) ?>
            <?php $this->show('form/card', [
                'id' => 'eg-formatset-publishing',
                'form' => $this->form,
                'fields' => ['published'],
                'after' => ['imagetypeset/publishing', ['form' => $eventgallery_makeDefaultForm]],
                'title' => $this->t('COM_EVENTGALLERY_IMAGETYPESET_CARD_PUBLISHING'),
            ]); ?>

            <?php // the events and images which use the set (imagetypeset/usedby) ?>
            <?php $this->show('form/card', [
                'id' => 'eg-formatset-usedby',
                'title' => $this->t('COM_EVENTGALLERY_IMAGETYPESET_CARD_USED_BY'),
                'after' => ['imagetypeset/usedby'],
            ]); ?>
        </div>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="option" value="com_eventgallery" />
    <input type="hidden" name="id" value="<?php echo esc_attr($eventgallery_id); ?>" />
    <input type="hidden" name="task" value="" />
</form>

<?php if (!$this->isNew && !$this->isDefault && $this->canChange): ?>
    <?php // a form of its own: the page form must not post the set's fields to the list task; back to this page afterwards ?>
    <?php $this->show('imagetypeset/makedefault', ['form' => $eventgallery_makeDefaultForm, 'id' => $eventgallery_id]); ?>
<?php endif; ?>
