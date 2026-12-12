<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * One card of an edit form: a heading and the fields below it, labels above the fields and the
 * hint of a field under it. The fields are printed by the platform (showFieldset(), showField()),
 * so the label, the required mark, the ids, the hint and showon stay as its form makes them.
 *
 *   $this->show('form/card', [
 *       'id'       => 'eg-watermark-basics',    // the card; its heading gets "<id>-heading"
 *       'title'    => $this->t('...'),          // the heading; default: the label of the fieldset
 *       'form'     => $this->form,
 *       'fieldset' => 'basics',                 // all fields of a fieldset, or
 *       'fields'   => ['name', 'description'],  // these fields, in this order
 *       'before'   => ['snippet/name', [...]],  // a snippet above the fields, with its values
 *       'after'    => ['form/record', ['id' => $id]], // a snippet below the fields
 *       'intro'    => 'COM_EVENTGALLERY_...',   // the line under the heading which says what the
 *                                               // card is for, with the links of the language string;
 *                                               // default: the description of the fieldset
 *       'meta'     => ['snippet/name', [...]],  // a snippet in the header, after the heading and intro
 *       'class'    => '',                       // more classes of the card
 *   ]);
 *
 * before, after and meta name a snippet - a name, or the name and its values - and never hold
 * markup (concepts/output-contract.md). See documentation_internal/concepts/backend-design.md,
 * "Forms".
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_form = $values['form'] ?? null;
$eventgallery_id = (string)($values['id'] ?? '');
$eventgallery_fieldset = (string)($values['fieldset'] ?? '');
$eventgallery_fields = (array)($values['fields'] ?? []);
$eventgallery_title = (string)($values['title'] ?? '');
$eventgallery_intro = $values['intro'] ?? null;
$eventgallery_class = trim('card eg-form-card ' . (string)($values['class'] ?? ''));

// the snippets around the fields: [name, values]
$eventgallery_parts = [];
foreach (['before', 'after', 'meta'] as $eventgallery_part) {
    $eventgallery_given = $values[$eventgallery_part] ?? null;
    if (is_string($eventgallery_given) && $eventgallery_given !== '') {
        $eventgallery_given = [$eventgallery_given];
    }
    $eventgallery_parts[$eventgallery_part] = is_array($eventgallery_given) && isset($eventgallery_given[0]) ? [(string)$eventgallery_given[0], (array)($eventgallery_given[1] ?? [])] : null;
}

if ($eventgallery_form !== null && $eventgallery_fieldset !== '') {
    foreach ($eventgallery_form->getFieldsets() as $eventgallery_set) {
        if ($eventgallery_set->name !== $eventgallery_fieldset) {
            continue;
        }
        if ($eventgallery_title === '' && !empty($eventgallery_set->label)) {
            $eventgallery_title = $this->t($eventgallery_set->label);
        }
        if ($eventgallery_intro === null && !empty($eventgallery_set->description)) {
            $eventgallery_intro = $eventgallery_set->description;
        }
    }
}

$eventgallery_headingId = $eventgallery_id !== '' ? $eventgallery_id . '-heading' : '';

?>
<section class="<?php echo esc_attr($eventgallery_class); ?>"<?php if ($eventgallery_id !== ''): ?> id="<?php echo esc_attr($eventgallery_id); ?>" aria-labelledby="<?php echo esc_attr($eventgallery_headingId); ?>"<?php endif; ?>>
    <div class="card-header eg-form-card__header">
        <h2<?php if ($eventgallery_headingId !== ''): ?> id="<?php echo esc_attr($eventgallery_headingId); ?>"<?php endif; ?>><?php echo esc_html($eventgallery_title); ?></h2>
        <?php if ((string)$eventgallery_intro !== ''): ?>
            <p class="eg-form-card__intro"><?php echo wp_kses_post($this->t((string)$eventgallery_intro)); ?></p>
        <?php endif; ?>
        <?php if ($eventgallery_parts['meta'] !== null) { $this->show($eventgallery_parts['meta'][0], $eventgallery_parts['meta'][1]); } ?>
    </div>
    <div class="card-body eg-form-card__body form-vertical">
        <?php if ($eventgallery_parts['before'] !== null) { $this->show($eventgallery_parts['before'][0], $eventgallery_parts['before'][1]); } ?>
        <?php if ($eventgallery_form !== null && $eventgallery_fieldset !== ''): ?>
            <?php $this->showFieldset($eventgallery_form, $eventgallery_fieldset); ?>
        <?php endif; ?>
        <?php if ($eventgallery_form !== null): ?>
            <?php foreach ($eventgallery_fields as $eventgallery_name): ?>
                <?php $this->showField($eventgallery_form, (string)$eventgallery_name); ?>
            <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($eventgallery_parts['after'] !== null) { $this->show($eventgallery_parts['after'][0], $eventgallery_parts['after'][1]); } ?>
    </div>
</section>
