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
 * Which mail a buyer gets, per mail purpose and language of the site - also where no email
 * template exists, which the list below cannot show (admin/tmpl/emailtemplates/default.php). See
 * Mail\EmailTemplateListData::overview().
 *
 * A cell says what is sent, warns when two published templates of one mail and language compete
 * (only the first is sent) and when a template cannot be rendered (the standard mail is sent in
 * its place), lists the own templates of exactly that purpose and language -
 * published or not, so nobody starts a second one by accident - and offers a new one only where
 * there is none yet. From md a table; below md one block per mail with one line per language. A
 * template and "New customisation" link the form where the platform has it; without the form a
 * template is its words and a cell offers no new one.
 *
 * On the view context of the backend (concepts/output-contract.md): every value through its
 * context. The view names purposeOverview.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

if (empty($this->purposeOverview)) {
    return;
}

$eventgallery_languages = array_keys(reset($this->purposeOverview)['languages']);
// the form of a template, where the platform has it
$eventgallery_withForm = $this->offers('emailtemplate');

/**
 * The own templates of one cell, or the link which starts the first one. A published template
 * which is not the one sent says so.
 */
$eventgallery_renderTemplates = function (array $eventgallery_templates, string $eventgallery_key, string $eventgallery_language, ?int $eventgallery_sentId) use ($eventgallery_withForm) {
    if (empty($eventgallery_templates)) {
        // a new template only where the platform has the form
        if ($eventgallery_withForm) { ?>
        <a class="eg-mailoverview__new" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=emailtemplate.add&defaultkey=' . $eventgallery_key . '&defaultlanguage=' . rawurlencode($eventgallery_language))); ?>">
            <span class="icon-plus" aria-hidden="true"></span>
            <?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_NEW')); ?>
        </a>
    <?php
        }
        return;
    }

    // the tags at the start of a line print nothing, so the markup keeps its bytes
    foreach ($eventgallery_templates as $eventgallery_template) { ?>
<?php if ($eventgallery_withForm): ?>
        <a class="eg-mailoverview__template" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=emailtemplate.edit&id=' . (int)$eventgallery_template['id'])); ?>">
            <span class="icon-edit" aria-hidden="true"></span>
<?php else: ?>
        <span class="eg-mailoverview__template">
<?php endif; ?>
            <?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_EDIT', (int)$eventgallery_template['id'])); ?>
            <?php if (!$eventgallery_template['published']): ?>
                <span class="eg-mailoverview__unpublished">(<?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_UNPUBLISHED')); ?>)</span>
            <?php elseif ($eventgallery_sentId !== null && (int)$eventgallery_template['id'] !== $eventgallery_sentId): ?>
                <span class="eg-mailoverview__unpublished">(<?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_LIST_NOT_SENT')); ?>)</span>
            <?php endif; ?>
<?php if ($eventgallery_withForm): ?>
        </a>
<?php else: ?>
        </span>
<?php endif; ?>
        <?php if (!empty($eventgallery_template['problem'])): ?>
            <span class="eg-list-warning" data-eg-mailoverview-problem="<?php echo esc_attr((int)$eventgallery_template['id']); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_PROBLEM', (int)$eventgallery_template['id'])); ?></span>
        <?php endif; ?>
    <?php }
};

/**
 * What one cell of a language says: what is sent, the warning of competing templates, the own
 * templates of the language.
 */
$eventgallery_renderLanguage = function (array $eventgallery_entry, string $eventgallery_key, string $eventgallery_language) use ($eventgallery_renderTemplates) { ?>
    <div class="eg-mailoverview__sent">
        <?php if ($eventgallery_entry['state'] == 'default'): ?>
            <span class="badge bg-secondary"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_DEFAULT', (string)$eventgallery_entry['defaultLanguage'])); ?></span>
        <?php elseif ($eventgallery_entry['state'] == 'own'): ?>
            <span class="badge bg-success"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_OWN', (int)$eventgallery_entry['id'])); ?></span>
        <?php else: ?>
            <span class="badge bg-success"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_ALL', (int)$eventgallery_entry['id'])); ?></span>
        <?php endif; ?>
    </div>
    <?php if ($eventgallery_entry['competing'] > 1): ?>
        <span class="eg-list-warning"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_COMPETING', $eventgallery_entry['competing'], (int)$eventgallery_entry['id'])); ?></span>
    <?php endif; ?>
    <?php $eventgallery_renderTemplates($eventgallery_entry['templates'], $eventgallery_key, $eventgallery_language, $eventgallery_entry['state'] == 'own' ? (int)$eventgallery_entry['id'] : null);
};

/**
 * The cell "All languages".
 */
$eventgallery_renderAll = function (array $eventgallery_purpose, string $eventgallery_key) use ($eventgallery_renderTemplates) { ?>
    <?php if ($eventgallery_purpose['allCompeting'] > 1): ?>
        <span class="eg-list-warning"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_COMPETING', $eventgallery_purpose['allCompeting'], (int)$eventgallery_purpose['allSent'])); ?></span>
    <?php endif; ?>
    <?php $eventgallery_renderTemplates($eventgallery_purpose['all'], $eventgallery_key, '*', $eventgallery_purpose['allSent'] !== null ? (int)$eventgallery_purpose['allSent'] : null);
};
?>

<div class="card eg-mailoverview">
    <div class="card-header eg-form-card__header">
        <h2><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_LABEL')); ?></h2>
        <p class="eg-form-card__intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_DESC')); ?></p>
    </div>
    <div class="card-body">
        <div class="d-none d-md-block">
            <table class="table eg-mailoverview__table">
                <thead>
                    <tr>
                        <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_PURPOSE')); ?></th>
                        <?php foreach ($eventgallery_languages as $eventgallery_language): ?>
                            <th scope="col"><?php echo esc_html($eventgallery_language); ?></th>
                        <?php endforeach; ?>
                        <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_ALL_LANGUAGES')); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($this->purposeOverview as $eventgallery_key => $eventgallery_purpose): ?>
                        <tr data-eg-mailoverview-key="<?php echo esc_attr($eventgallery_key); ?>">
                            <th scope="row"><?php echo esc_html($this->t($eventgallery_purpose['label'])); ?></th>
                            <?php foreach ($eventgallery_purpose['languages'] as $eventgallery_language => $eventgallery_entry): ?>
                                <td data-eg-mailoverview-language="<?php echo esc_attr($eventgallery_language); ?>" data-eg-mailoverview-state="<?php echo esc_attr($eventgallery_entry['state']); ?>">
                                    <?php $eventgallery_renderLanguage($eventgallery_entry, $eventgallery_key, $eventgallery_language); ?>
                                </td>
                            <?php endforeach; ?>
                            <td data-eg-mailoverview-language="*">
                                <?php $eventgallery_renderAll($eventgallery_purpose, $eventgallery_key); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php // below md: one block per mail, one line per language; the links wrap ?>
        <div class="d-md-none eg-mailoverview__blocks">
            <?php foreach ($this->purposeOverview as $eventgallery_key => $eventgallery_purpose): ?>
                <section class="eg-mailoverview__block" data-eg-mailblock-key="<?php echo esc_attr($eventgallery_key); ?>">
                    <h3 class="eg-mailoverview__blocktitle"><?php echo esc_html($this->t($eventgallery_purpose['label'])); ?></h3>
                    <?php foreach ($eventgallery_purpose['languages'] as $eventgallery_language => $eventgallery_entry): ?>
                        <div class="eg-mailoverview__line" data-eg-mailblock-language="<?php echo esc_attr($eventgallery_language); ?>">
                            <span class="eg-mailoverview__language"><?php echo esc_html($eventgallery_language); ?></span>
                            <?php $eventgallery_renderLanguage($eventgallery_entry, $eventgallery_key, $eventgallery_language); ?>
                        </div>
                    <?php endforeach; ?>
                    <div class="eg-mailoverview__line" data-eg-mailblock-language="*">
                        <span class="eg-mailoverview__language"><?php echo esc_html($this->t('COM_EVENTGALLERY_EMAILTEMPLATES_OVERVIEW_ALL_LANGUAGES')); ?></span>
                        <?php $eventgallery_renderAll($eventgallery_purpose, $eventgallery_key); ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
</div>
