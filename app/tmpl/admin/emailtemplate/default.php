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
 * The form of an email template on the form frame. Main column: which mail and language the
 * template is for, and its content - subject, body, attachments - with the line on the text filter
 * of the platform (emailtemplate/filternote, the key the view names). Right column: whether it is
 * sent, and the ID. Below both, the preview and the references of the placeholders and of the
 * frame. See documentation_internal/concepts/mails.md, "The back end".
 *
 * On the view context of the backend: the cards as snippets, the fields printed by the platform,
 * the token behind its control (concepts/output-contract.md).
 *
 * The preview is filled by media/backend/js/EmailTemplatePreview.js: it posts the form as it is
 * typed, with its token field, to the task emailtemplate.preview of the template and puts the
 * answer into the iframe. The iframe is sandboxed without scripts - a template is HTML somebody
 * wrote - and keeps the styles of the mail away from the back end and the other way round. The
 * same script asks before "Send test mail" and "Load Default" leave changes which are not saved
 * (data-eg-unsaved-*).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Emailtemplate\HtmlView $this
 */

$eventgallery_id = (int)($this->item->id ?? 0);
// the sentence of the override folder, with the folder as code where it names it
$eventgallery_override = preg_split('~%(?:1\$)?s~', $this->t('COM_EVENTGALLERY_EMAILTEMPLATE_BLOCKS_OVERRIDE'), 2);

?>

<form class="form-validate eg-emailtemplate-page" action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&layout=edit&id=' . $eventgallery_id)); ?>" method="POST" name="adminForm" id="adminForm"
      data-eg-unsaved-testmail="<?php echo esc_attr($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_UNSAVED_TESTMAIL')); ?>"
      data-eg-unsaved-default="<?php echo esc_attr($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_UNSAVED_DEFAULT')); ?>">

    <div class="eg-form-layout">
        <div class="eg-form-layout__main">
            <?php $this->show('form/card', [
                'id' => 'eg-emailtemplate-basics',
                'form' => $this->form,
                'fieldset' => 'basics',
            ]); ?>

            <?php $this->show('form/card', [
                'id' => 'eg-emailtemplate-content',
                'form' => $this->form,
                'fieldset' => 'content',
                'after' => ['emailtemplate/filternote', ['key' => $this->filterNote]],
            ]); ?>
        </div>

        <div class="eg-form-layout__side">
            <?php $this->show('form/card', [
                'id' => 'eg-emailtemplate-publishing',
                'form' => $this->form,
                'fieldset' => 'publishing',
                'after' => ['form/record', ['id' => $eventgallery_id]],
            ]); ?>
        </div>
    </div>

    <div class="card eg-mailpreview"
         data-eg-mailpreview
         data-url="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=emailtemplate.preview&id=' . $eventgallery_id, false)); ?>"
         data-message-failed="<?php echo esc_attr($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PREVIEW_FAILED')); ?>">
        <div class="card-header eg-form-card__header eg-mailpreview__header">
            <h2><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PREVIEW_LABEL')); ?></h2>
            <div class="eg-mailpreview__tools">
                <div class="btn-group" role="group" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PREVIEW_LABEL')); ?>">
                    <button type="button" class="btn btn-sm btn-secondary active" data-eg-mailpreview-mode="desktop" aria-pressed="true"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PREVIEW_DESKTOP')); ?></button>
                    <button type="button" class="btn btn-sm btn-secondary" data-eg-mailpreview-mode="phone" aria-pressed="false"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PREVIEW_PHONE')); ?></button>
                    <button type="button" class="btn btn-sm btn-secondary" data-eg-mailpreview-mode="text" aria-pressed="false"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PREVIEW_TEXT')); ?></button>
                </div>
                <button type="button" class="btn btn-sm btn-primary" data-eg-mailpreview-refresh>
                    <span class="icon-refresh" aria-hidden="true"></span>
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PREVIEW_REFRESH')); ?>
                </button>
            </div>
        </div>
        <div class="card-body">
            <p class="eg-mailpreview__description"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PREVIEW_DESC')); ?></p>

            <div class="alert alert-warning" data-eg-mailpreview-noframe hidden><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PREVIEW_NOFRAME')); ?></div>
            <div class="alert alert-danger" data-eg-mailpreview-error hidden>
                <strong><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PREVIEW_ERROR')); ?></strong>
                <span data-eg-mailpreview-error-message></span>
            </div>

            <p class="eg-mailpreview__subject">
                <span class="eg-mailpreview__subject-label"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PREVIEW_SUBJECT')); ?>:</span>
                <strong data-eg-mailpreview-subject></strong>
            </p>

            <div class="eg-mailpreview__stage" data-eg-mailpreview-stage data-mode="desktop">
                <iframe class="eg-mailpreview__frame" data-eg-mailpreview-frame sandbox="allow-same-origin" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PREVIEW_LABEL')); ?>"></iframe>
                <pre class="eg-mailpreview__text" data-eg-mailpreview-text hidden></pre>
            </div>
        </div>
    </div>

    <details class="card eg-disclosure eg-mailplaceholders">
        <summary class="card-header"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PLACEHOLDERS_LABEL')); ?></summary>
        <div class="card-body">
            <p><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PLACEHOLDERS_DESC')); ?></p>
            <?php foreach ($this->placeholders as $eventgallery_key => $eventgallery_placeholders): ?>
                <table class="table table-sm eg-mailplaceholders__table" data-eg-mailplaceholders="<?php echo esc_attr($eventgallery_key); ?>" <?php if ($eventgallery_key != $this->item->key): ?>hidden<?php endif; ?>>
                    <thead>
                        <tr>
                            <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PLACEHOLDERS_PLACEHOLDER')); ?></th>
                            <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_PLACEHOLDERS_EXAMPLE')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eventgallery_placeholders as $eventgallery_placeholder): ?>
                            <tr>
                                <td><code><?php echo esc_html($eventgallery_placeholder['placeholder']); ?></code></td>
                                <td><?php echo esc_html($eventgallery_placeholder['example']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
        </div>
    </details>

    <details class="card eg-disclosure eg-mailplaceholders">
        <summary class="card-header"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_BLOCKS_LABEL')); ?></summary>
        <div class="card-body">
            <p><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_BLOCKS_FRAME')); ?></p>
            <table class="table table-sm">
                <tbody>
                    <tr><td><code>{block name=content}</code></td><td><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_BLOCKS_CONTENT')); ?></td></tr>
                    <tr><td><code>{block name=preheader}</code></td><td><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_BLOCKS_PREHEADER')); ?></td></tr>
                    <tr><td><code>{block name=footer}</code></td><td><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_BLOCKS_FOOTER')); ?></td></tr>
                    <tr><td><code>{block name=lang}</code></td><td><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_BLOCKS_LANG')); ?></td></tr>
                </tbody>
            </table>
            <p><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATE_BLOCKS_OPTIONS')); ?></p>
            <?php if ($this->overrideDirectory !== null): ?>
                <p><?php echo esc_html($eventgallery_override[0]); ?><code><?php echo esc_html($this->overrideDirectory); ?></code><?php echo esc_html($eventgallery_override[1] ?? ''); ?></p>
            <?php endif; ?>
        </div>
    </details>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="option" value="com_eventgallery" />
    <input type="hidden" name="id" value="<?php echo esc_attr($eventgallery_id); ?>" />
    <input type="hidden" name="task" value="" />
</form>
