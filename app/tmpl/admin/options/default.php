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
 * The options of the component as a screen of the backend: a tab per fieldset of config.xml, the
 * fields of each with their labels above them (snippet options/tab), the form posted to the
 * screen itself with the task of the toolbar. Joomla shows its own screen for the options
 * (com_config) and renders this template nowhere; the WordPress plugin shows it at its screen of
 * the options. The view hands over the form and the tabs: the name of each fieldset with the key
 * of its label. See documentation_internal/architecture/wordpress-backend.md, "The options".
 *
 * On the view context of the backend: the tabs and the fields printed by the platform, the token
 * behind its control (concepts/output-contract.md).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

$eventgallery_tabs = [];
foreach ($this->tabs as $eventgallery_name => $eventgallery_label) {
    $eventgallery_tabs[(string)$eventgallery_name] = ['label' => (string)$eventgallery_label, 'snippet' => 'options/tab', 'values' => ['form' => $this->form, 'fieldset' => (string)$eventgallery_name]];
}

?>

<form class="form-validate" data-eg-options-form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=options')); ?>" method="POST" name="adminForm" id="adminForm">

    <?php // the tabs of the options, labels above the fields, as the tabs below the cards of the event form ?>
    <div class="eg-form-tabs form-vertical">
        <?php $this->showTabs('optionsTabs', $eventgallery_tabs, (string)array_key_first($eventgallery_tabs)); ?>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="task" value="" />
</form>
