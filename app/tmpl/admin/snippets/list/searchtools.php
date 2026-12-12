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
 * The search tools of a list on a platform without Joomla's (the WordPress plugin; Joomla prints
 * its own, Common\View::showSearchTools()): the search with a hidden label and the button Search,
 * Filter Options and Clear in one group (as Joomla groups them, so they wrap as one), the sort
 * select, and the filter selects in a bar below which is open while the list is filtered. The
 * fields are the ones of the filter form of the list (forms/filter_<list>.xml), bound with the
 * state of the list; the page size is no field here.
 *
 * The tools stand inside the form of the list, so they are no form of their own: the script of the
 * platform reads the fields of [data-eg-list-tools] and opens the address of the list with them
 * (data-eg-action) when a select changes, on Enter in the search and on Search. Filter Options
 * shows and hides the bar ([data-eg-list-filter-toggle], aria-expanded). Clear is a link.
 *
 *   $this->show('list/searchtools', [
 *       'action'  => $address,      // the address of the list, without its search, filters and page
 *       'clear'   => $clear,        // the address of the list without the search and the filters
 *       'search'  => $field,        // the field filter[search], or null
 *       'filters' => [$field, ...], // the other fields of filter[...]
 *       'showon'  => [$id => $json], // the conditions of a filter which shows only for some
 *                                    // values of another (data-showon, as Joomla writes them)
 *       'sort'    => $field,        // the field list[fullordering], or null
 *       'open'    => true,          // the list is filtered: the bar of the filters is open
 *   ]);
 *
 * Every value through its context, every control through the platform ($this->showControl()).
 * See documentation_internal/architecture/wordpress-backend-view.md, "The view context".
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_search = $values['search'] ?? null;
$eventgallery_sort = $values['sort'] ?? null;
$eventgallery_filters = (array)($values['filters'] ?? []);
$eventgallery_showOn = (array)($values['showon'] ?? []);
$eventgallery_open = !empty($values['open']);
$eventgallery_submit = $this->t('JSEARCH_FILTER_SUBMIT');
?>
<div class="js-stools" role="search" aria-label="<?php echo esc_attr($this->t('JSEARCH_TOOLS')); ?>" data-eg-list-tools data-eg-action="<?php echo esc_url((string)$values['action']); ?>">
    <div class="js-stools-container-bar">
        <div class="btn-toolbar">
            <?php if ($eventgallery_search !== null): ?>
                <div class="filter-search-bar btn-group">
                    <div class="input-group">
                        <label for="<?php echo esc_attr($eventgallery_search->id); ?>" class="visually-hidden"><?php echo esc_html($this->t((string)$eventgallery_search->getAttribute('label'))); ?></label>
                        <?php $this->showControl($eventgallery_search); ?>
                        <button type="button" class="btn btn-primary" data-eg-list-search title="<?php echo esc_attr($eventgallery_submit); ?>"><span class="icon-search" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($eventgallery_submit); ?></span></button>
                    </div>
                </div>
            <?php endif; ?>
            <div class="filter-search-actions btn-group">
                <?php if ($eventgallery_filters !== []): ?>
                    <button type="button" class="btn btn-primary js-stools-btn-filter" data-eg-list-filter-toggle aria-controls="eg-list-filters" aria-expanded="<?php echo esc_attr($eventgallery_open ? 'true' : 'false'); ?>"><?php echo esc_html($this->t('JFILTER_OPTIONS')); ?></button>
                <?php endif; ?>
                <a class="btn btn-primary js-stools-btn-clear" href="<?php echo esc_url((string)$values['clear']); ?>"><?php echo esc_html($this->t('JSEARCH_FILTER_CLEAR')); ?></a>
            </div>
            <?php if ($eventgallery_sort !== null): ?>
                <div class="ordering-select">
                    <div class="js-stools-field-list">
                        <label for="<?php echo esc_attr($eventgallery_sort->id); ?>" class="visually-hidden"><?php echo esc_html($this->t((string)$eventgallery_sort->getAttribute('label'))); ?></label>
                        <?php $this->showControl($eventgallery_sort); ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($eventgallery_filters !== []): ?>
        <div class="js-stools-container-filters" id="eg-list-filters" data-eg-list-filters<?php if (!$eventgallery_open): ?> hidden<?php endif; ?>>
            <div class="js-stools-container-filters-inner">
                <?php foreach ($eventgallery_filters as $eventgallery_field): ?>
                    <div class="js-stools-field-filter"<?php if (isset($eventgallery_showOn[$eventgallery_field->id])): ?> data-showon="<?php echo esc_attr((string)$eventgallery_showOn[$eventgallery_field->id]); ?>"<?php endif; ?>>
                        <label for="<?php echo esc_attr($eventgallery_field->id); ?>" class="visually-hidden"><?php echo esc_html($this->t((string)$eventgallery_field->getAttribute('label'))); ?></label>
                        <?php $this->showControl($eventgallery_field); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
