<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Mail\EmailTemplateListData;

defined('ABSPATH') || exit;

/**
 * The email templates: "Which mail is sent" (the snippet emailtemplates/overview) and the own
 * templates, grouped by mail - one tbody per mail with a rowgroup header -, with the mail and
 * language as the link, the subject, the language, published and the ID. No ordering, no limit, no
 * page footer: a site has a handful of templates, and of two published ones of a mail and language
 * the older is sent, which the row says. The name links the form where the platform has it. See
 * documentation_internal/concepts/mails.md, "The back end".
 *
 * On the view context of the backend: every value through its context, the check boxes and the
 * state toggle printed by the platform, the token as a snippet (concepts/output-contract.md). The
 * view names purposeOverview, groups, sentIds and canChange (Mail\EmailTemplateListData).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

$eventgallery_i = 0;
// the form of a template, where the platform has it
$eventgallery_withForm = $this->offers('emailtemplate');
$eventgallery_sentIds = (array)$this->sentIds;

?>

<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=emailtemplates')); ?>"
      method="post" name="adminForm" id="adminForm">
    <div id="j-main-container" class="j-main-container">
        <?php $this->show('emailtemplates/overview'); ?>

        <h2 class="eg-mailoverview__listtitle"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_LIST_LABEL')); ?></h2>

        <?php if (empty($this->groups)): ?>
            <div class="alert alert-info eg-list-empty" data-eg-empty>
                <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($this->t('INFO')); ?></span>
<?php // the tags at the start of the line print nothing, so the markup keeps its bytes ?>
<?php if ($eventgallery_withForm): ?>
                <?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_LIST_EMPTY')); ?>
<?php else: ?>
<?php // no form, so no sentence which leads to one: only the neutral hint ?>
                <span data-eg-empty-hint><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_LIST_EMPTY_NO_FORM')); ?></span>
<?php endif; ?>
            </div>
        <?php else: ?>
            <p class="eg-list-intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_LIST_INTRO')); ?></p>

            <table class="table eg-list-table eg-mailtemplates" id="emailtemplateList">
                <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_TABLE_CAPTION')); ?></caption>
                <thead>
                    <tr>
                        <td class="w-1 text-center">
                            <?php $this->showCheckAll(); ?>
                        </td>
                        <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_HEADING_TEMPLATE')); ?></th>
                        <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_LANGUAGE')); ?></th>
                        <th scope="col" class="w-1 text-center"><span class="eg-list-heading"><?php echo esc_html($this->t('JPUBLISHED')); ?></span><span class="icon-publish eg-list-heading-icon" aria-hidden="true"></span></th>
                        <th scope="col" class="w-1 d-none d-lg-table-cell"><?php echo esc_html($this->t('JGRID_HEADING_ID')); ?></th>
                    </tr>
                </thead>
                <?php foreach ($this->groups as $eventgallery_key => $eventgallery_group):
                    $eventgallery_purpose = $this->t($eventgallery_group['label']); ?>
                    <tbody data-eg-mailtemplates-group="<?php echo esc_attr((string)$eventgallery_key); ?>">
                        <tr class="eg-mailtemplates-group">
                            <th scope="rowgroup" colspan="5">
                                <?php echo esc_html($eventgallery_purpose); ?>
                                <span class="eg-list-muted-inline"><?php echo esc_html($this->plural('COM_EVENTGALLERY_EMAILTEMPLATES_GROUP_COUNT', count($eventgallery_group['items']))); ?></span>
                            </th>
                        </tr>
                        <?php foreach ($eventgallery_group['items'] as $eventgallery_item):
                            $eventgallery_id = (int)$eventgallery_item->id;
                            $eventgallery_language = $eventgallery_item->language === '*' ? $this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_ALL_LANGUAGES') : (string)$eventgallery_item->language;
                            $eventgallery_name = $eventgallery_purpose . ' · ' . $eventgallery_language;
                            $eventgallery_subject = trim((string)$eventgallery_item->subject);
                            $eventgallery_published = (int)$eventgallery_item->published === 1;
                            $eventgallery_notSent = EmailTemplateListData::isNotSent($eventgallery_item, $eventgallery_sentIds);
                            ?>
                            <tr class="row<?php echo esc_attr($eventgallery_i % 2); ?>" data-eg-published="<?php echo esc_attr((int)$eventgallery_item->published); ?>">
                                <td class="text-center">
                                    <?php $this->showCheckbox($eventgallery_i, $eventgallery_id, $eventgallery_name . ' #' . $eventgallery_id); ?>
                                </td>
                                <th scope="row" class="eg-list-name">
<?php if ($eventgallery_withForm): ?>
                                    <a class="eg-list-name__link" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=emailtemplate.edit&id=' . $eventgallery_id)); ?>"><?php echo esc_html($eventgallery_name); ?></a>
<?php else: ?>
                                    <span class="eg-list-name__link"><?php echo esc_html($eventgallery_name); ?></span>
<?php endif; ?>
                                    <?php if ($eventgallery_notSent || !$eventgallery_published): ?>
                                        <span class="eg-list-badges">
                                            <?php if ($eventgallery_notSent): ?>
                                                <span class="badge eg-badge-warning" data-eg-badge="not-sent"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_LIST_NOT_SENT')); ?></span>
                                            <?php endif; ?>
                                            <?php if (!$eventgallery_published): ?>
                                                <span class="badge eg-badge-neutral" data-eg-badge="unpublished"><?php echo esc_html($this->t('JUNPUBLISHED')); ?></span>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="eg-list-muted">
                                        <?php echo esc_html($eventgallery_subject !== '' ? $eventgallery_subject : $this->t('COM_EVENTGALLERY_EMAILTEMPLATES_LIST_STANDARD_SUBJECT')); ?>
                                    </span>
                                </th>
                                <td class="d-none d-md-table-cell"><span class="badge eg-badge-neutral"><?php echo esc_html($eventgallery_language); ?></span></td>
                                <td class="text-center">
                                    <?php $this->showPublished($eventgallery_published, $eventgallery_i, 'emailtemplates.', $this->canChange, $eventgallery_name . ' #' . $eventgallery_id); ?>
                                </td>
                                <td class="d-none d-lg-table-cell eg-list-id"><?php echo esc_html($eventgallery_id); ?></td>
                            </tr>
                        <?php $eventgallery_i++; endforeach; ?>
                    </tbody>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />
</form>
