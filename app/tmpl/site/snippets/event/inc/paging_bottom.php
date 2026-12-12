<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\View\Paging;

defined('ABSPATH') || exit;
/**
 * The paging below a list: an eg-pagination with the previous and the next page, the window of
 * page numbers (the first and the last page beside a gap when the window does not reach them)
 * and the counter "Page X of Y", built from the paging of the list as a value of the
 * application ($this->paging, Library\View\Paging) - the numbers, the window and the addresses
 * Joomla's pagination has on Joomla. The event page prints it when the option "Paging" of the
 * events list is on, the lists of events always (events/inc/paging_bottom sets
 * $this->pagingAlways); until 7.0.0 both had a copy. $this->pageNav, the pagination of the
 * platform this snippet read before, stays on the page for the overrides of a site.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$eventgallery_paging = $this->paging ?? null;
if (!$eventgallery_paging instanceof Paging) {
    return;
}

if (!($this->pagingAlways ?? false) && !$this->config->getEventsList()->doEventPaging()) {
    return;
}

$eventgallery_total = $eventgallery_paging->pages();
if ($eventgallery_total <= 1) {
    return;
}

$eventgallery_window = $eventgallery_paging->window();
$eventgallery_firstInWindow = count($eventgallery_window) > 0 ? min($eventgallery_window) : 1;
$eventgallery_lastInWindow = count($eventgallery_window) > 0 ? max($eventgallery_window) : 1;
$eventgallery_current = $eventgallery_paging->current();
$eventgallery_previous = $eventgallery_paging->previous();
$eventgallery_next = $eventgallery_paging->next();
$eventgallery_first = $eventgallery_firstInWindow > 1 ? $eventgallery_paging->address(1) : '';
$eventgallery_last = $eventgallery_lastInWindow < $eventgallery_total ? $eventgallery_paging->address($eventgallery_total) : '';
// the current page is no link
$eventgallery_addresses = [];
foreach ($eventgallery_window as $eventgallery_number) {
    $eventgallery_addresses[$eventgallery_number] = $eventgallery_number === $eventgallery_current ? '' : $eventgallery_paging->address($eventgallery_number);
}
?>
<nav class="eg-pagination" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PAGING_LABEL')) ?>">
    <div class="eg-pagination__row">
        <ul class="eg-pagination__list">
            <li>
                <?php IF ($eventgallery_previous !== ''): ?>
                    <a class="eg-btn eg-btn--quiet eg-btn--sm eg-btn--icon eg-pagination__link eg-pagination__prev" href="<?php echo esc_url($eventgallery_previous) ?>" aria-label="<?php echo esc_attr($this->t('JPREV')) ?>" title="<?php echo esc_attr($this->t('JPREV')) ?>"><?php $this->showIcon('chevron-left', 'eg-icon--rtl-flip'); ?></a>
                <?php ELSE: ?>
                    <span class="eg-btn eg-btn--quiet eg-btn--sm eg-btn--icon eg-pagination__link eg-pagination__prev" aria-disabled="true"><?php $this->showIcon('chevron-left', 'eg-icon--rtl-flip'); ?></span>
                <?php ENDIF; ?>
            </li>
            <?php IF ($eventgallery_first !== ''): ?>
                <li class="eg-pagination__number"><a class="eg-btn eg-btn--quiet eg-btn--sm eg-pagination__link" href="<?php echo esc_url($eventgallery_first) ?>">1</a></li>
                <?php IF ($eventgallery_firstInWindow > 2): ?><li class="eg-pagination__gap" aria-hidden="true">&hellip;</li><?php ENDIF; ?>
            <?php ENDIF; ?>
            <?php foreach ($eventgallery_addresses as $eventgallery_number => $eventgallery_address): ?>
                <li class="eg-pagination__number">
                    <?php IF ($eventgallery_address === ''): ?>
                        <a class="eg-btn eg-btn--quiet eg-btn--sm eg-pagination__link" href="#" aria-current="page"><?php echo esc_html($eventgallery_number) ?></a>
                    <?php ELSE: ?>
                        <a class="eg-btn eg-btn--quiet eg-btn--sm eg-pagination__link" href="<?php echo esc_url($eventgallery_address) ?>"><?php echo esc_html($eventgallery_number) ?></a>
                    <?php ENDIF; ?>
                </li>
            <?php endforeach; ?>
            <?php IF ($eventgallery_last !== ''): ?>
                <?php IF ($eventgallery_lastInWindow < $eventgallery_total - 1): ?><li class="eg-pagination__gap" aria-hidden="true">&hellip;</li><?php ENDIF; ?>
                <li class="eg-pagination__number"><a class="eg-btn eg-btn--quiet eg-btn--sm eg-pagination__link" href="<?php echo esc_url($eventgallery_last) ?>"><?php echo esc_html($eventgallery_total) ?></a></li>
            <?php ENDIF; ?>
            <li>
                <?php IF ($eventgallery_next !== ''): ?>
                    <a class="eg-btn eg-btn--quiet eg-btn--sm eg-btn--icon eg-pagination__link eg-pagination__next" href="<?php echo esc_url($eventgallery_next) ?>" aria-label="<?php echo esc_attr($this->t('JNEXT')) ?>" title="<?php echo esc_attr($this->t('JNEXT')) ?>"><?php $this->showIcon('chevron-right', 'eg-icon--rtl-flip'); ?></a>
                <?php ELSE: ?>
                    <span class="eg-btn eg-btn--quiet eg-btn--sm eg-btn--icon eg-pagination__link eg-pagination__next" aria-disabled="true"><?php $this->showIcon('chevron-right', 'eg-icon--rtl-flip'); ?></span>
                <?php ENDIF; ?>
            </li>
        </ul>
        <span class="eg-pagination__info"><?php echo esc_html($this->t('JLIB_HTML_PAGE_CURRENT_OF_TOTAL', $eventgallery_current, $eventgallery_total)); ?></span>
    </div>
</nav>
