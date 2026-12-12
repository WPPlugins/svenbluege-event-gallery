<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\View\Paging;

defined('ABSPATH') || exit;
/**
 * The toolbar above the images of an event with the option "Use paging" on: on the left which
 * images the page shows and how many the visitor may see ("1–24 of 143"), on the right the page
 * sizes as a segmented control (eg-segmented, a role="group" named "Images per page") - the
 * page size of the menu item or the options (L), 2L, 4L and All, with the size the visitor
 * chose when it is none of them. Every size is a link to the first page at that size (limit=N,
 * limitstart=0 on Joomla), which the paging of the list as a value of the application hands out
 * ($this->paging, Library\View\Paging; a list which offers no sizes gets no toolbar); the
 * active one carries aria-current. On Joomla the model
 * keeps the size in Joomla's user state, so the next page and a later visit keep it. No form
 * and no script: the links work without JavaScript and can be shared; rel="nofollow" keeps
 * crawlers to the pages of the default size, as the form of 6.x did. A list which fits on one
 * page at the smallest size has nothing to choose and gets no toolbar. The visible label
 * "Per page" goes in a narrow container; the name of the group stays for a screen reader.
 *
 * Until 7.0.0 this was a select of ten fixed sizes in a form named adminForm, which a script
 * submitted on a change. The name of the snippet stays for overrides.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$eventgallery_paging = $this->paging ?? null;
if (!$this->config->getEventsList()->doEventPaging() || !$eventgallery_paging instanceof Paging || !$eventgallery_paging->offersPageSizes()) {
    return;
}

$eventgallery_total = $eventgallery_paging->total();
$eventgallery_sizes = $eventgallery_paging->pageSizes((int) $this->config->getEventsList()->getMaxImagesPerPage());
if ($eventgallery_total <= min(array_diff($eventgallery_sizes, [Paging::ALL]))) {
    return;
}

$eventgallery_current = $eventgallery_paging->pageSize();
$eventgallery_first = $eventgallery_paging->firstNumber();
$eventgallery_last = $eventgallery_paging->lastNumber();
$eventgallery_name = isset($this->folder) && $this->folder->hasOnlyVideos() ? 'COM_EVENTGALLERY_PAGING_SIZES_VIDEOS' : 'COM_EVENTGALLERY_PAGING_SIZES';
?>
<div class="eg-pagination eg-pagination--top">
    <div class="eg-pagination__row">
        <p class="eg-pagination__range"><?php echo esc_html($this->plural('COM_EVENTGALLERY_PAGING_RANGE', $eventgallery_last - $eventgallery_first + 1, $eventgallery_first, $eventgallery_last, $eventgallery_total)) ?></p>
        <div class="eg-pagination__sizes">
            <span class="eg-pagination__sizes-label" aria-hidden="true"><?php echo esc_html($this->t('COM_EVENTGALLERY_PAGING_PER_PAGE')) ?></span>
            <div class="eg-segmented" role="group" aria-label="<?php echo esc_attr($this->t($eventgallery_name)) ?>">
<?php foreach ($eventgallery_sizes as $eventgallery_size): ?>
                <a class="eg-segmented__item" href="<?php echo esc_url($eventgallery_paging->sizeAddress($eventgallery_size)) ?>" rel="nofollow"<?php IF ($eventgallery_size === $eventgallery_current): ?> aria-current="true"<?php ENDIF ?>><?php echo esc_html($eventgallery_size === Paging::ALL ? $this->t('JALL') : (int) $eventgallery_size) ?></a>
<?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
