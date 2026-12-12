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
 * The tab "Sharing & downloads" of the event form: the switches of this event for the share
 * buttons, the image by mail, the report and the download, and who may download the original
 * (the fields attribs[...]). The access policy of a visitor reads them per event. The content of
 * a tab of showTabs().
 *
 *   'sharing' => ['label' => '...', 'snippet' => 'event/tab_sharing', 'values' => ['form' => $form]],
 *
 * See documentation_internal/concepts/event-form.md, "The tabs below the cards".
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

?>
            <?php $this->showFieldset($values['form'], 'basic');
