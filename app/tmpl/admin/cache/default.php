<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\BatchTexts;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\CacheListing;

defined('ABSPATH') || exit;

/**
 * Clear Cache: the line of what it does, and the element the panel mounts on with the address of
 * its task, the caches as groups and rows, and its texts. The groups and rows are those of the
 * caches in the listing the view hands over (Library\Backend\CacheListing): all five on Joomla,
 * the image cache alone in the WordPress plugin. On the view context of the backend: every value
 * through its context. See documentation_internal/concepts/maintenance-screens.md.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Cache\HtmlView $this
 */

// This order is the order on the screen: BatchItemList walks the groups as they
// come and drops the ones which have nothing in them. The four caches below have
// one row each, the image cache has one per event - so the short groups come
// first, instead of sitting behind a few hundred rows.
$eventgallery_groupLabels = [
    'flickr' => 'COM_EVENTGALLERY_CLEAR_CACHE_FOLDER_FLICKR',
    'googlephotos' => 'COM_EVENTGALLERY_CLEAR_CACHE_FOLDER_GOOGLE_PHOTOS_API',
    'googlephotossharedpage' => 'COM_EVENTGALLERY_CLEAR_CACHE_FOLDER_GOOGLE_PHOTOS_SHAREDPAGE',
    'general' => 'COM_EVENTGALLERY_CLEAR_CACHE_FOLDER_GENERAL',
    'images' => 'COM_EVENTGALLERY_CLEAR_CACHE_FOLDER_IMAGES',
];
// the image cache has one row per event, so its heading names the sum of them
$eventgallery_imagesTotal = CacheListing::formatted((int) array_sum(array_column($this->folders['images'] ?? [], 'bytes')));
$eventgallery_groups = [];
foreach ($eventgallery_groupLabels as $eventgallery_cache => $eventgallery_label) {
    if (isset($this->folders[$eventgallery_cache])) {
        $eventgallery_displayname = $this->t($eventgallery_label) . ($eventgallery_cache === 'images' ? ' (' . $eventgallery_imagesTotal . ')' : '');
        $eventgallery_groups[] = ['displayname' => $eventgallery_displayname, 'name' => $eventgallery_cache];
    }
}

$eventgallery_elements = [];
foreach (['googlephotos', 'googlephotossharedpage', 'flickr', 'general'] as $eventgallery_cache) {
    if (isset($this->folders[$eventgallery_cache])) {
        $eventgallery_entry = $this->folders[$eventgallery_cache];
        $eventgallery_elements[] = ['group' => $eventgallery_cache, 'name' => $this->t('COM_EVENTGALLERY_CLEAR_CACHE_CACHED_CONTENT'), 'value' => $eventgallery_cache, 'count' => $eventgallery_entry['count'], 'size' => $eventgallery_entry['size'], 'bytes' => $eventgallery_entry['bytes'], 'checked' => false];
    }
}

foreach ($this->folders['images'] ?? [] as $eventgallery_foldername => $eventgallery_entry) {
    $eventgallery_elements[] = ['group' => 'images', 'name' => $eventgallery_foldername, 'value' => $eventgallery_foldername, 'count' => $eventgallery_entry['count'], 'size' => $eventgallery_entry['size'], 'bytes' => $eventgallery_entry['bytes'], 'checked' => false];
}

?>

<p class="eg-list-intro"><?php echo wp_kses_post($this->t('COM_EVENTGALLERY_CLEAR_CACHE_INTRO')); ?></p>

<div id="cacheclear"
     data-csrf-token="<?php echo esc_attr($this->csrfToken) ?>"
     data-token-header="<?php echo esc_attr($this->tokenHeader) ?>"
     data-cache-clear-url="<?php echo esc_url($this->url('index.php?option=com_eventgallery&format=json&task=cache.process', false));?>"
     data-elements-json="<?php echo esc_attr(json_encode($eventgallery_elements)); ?>"
     data-groups-json="<?php echo esc_attr(json_encode($eventgallery_groups)); ?>"
     data-i18n="<?php echo esc_attr(BatchTexts::json([
         'COM_EVENTGALLERY_CLEAR_CACHE_EMPTIED',
         'COM_EVENTGALLERY_CLEAR_CACHE_START_BUTTON',
         'COM_EVENTGALLERY_CLEAR_CACHE_SELECT_HINT',
         'COM_EVENTGALLERY_CLEAR_CACHE_CONFIRM',
         'COM_EVENTGALLERY_CLEAR_CACHE_CONFIRM_1',
         'COM_EVENTGALLERY_BATCHRUN_SORT_SIZE_DESC',
         'COM_EVENTGALLERY_BATCHRUN_SORT_SIZE_ASC',
         'COM_EVENTGALLERY_BATCHRUN_SORT_NAME_ASC',
         'COM_EVENTGALLERY_BATCHRUN_SORT_NAME_DESC',
     ])); ?>"
></div>

<form action="<?php echo esc_url($this->url('index.php')); ?>" method="post" name="adminForm" id="adminForm">
<input type="hidden" name="option" value="com_eventgallery" />
<input type="hidden" name="task" value="cache.display" />
<?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
</form>
