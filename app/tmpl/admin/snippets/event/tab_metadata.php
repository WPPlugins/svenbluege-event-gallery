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
 * The tab "Search engines" of the event form: the meta keywords and the meta description of the
 * event, a text per language (the fields metadata[...]). The content of a tab of showTabs().
 *
 *   'metadata' => ['label' => '...', 'snippet' => 'event/tab_metadata', 'values' => ['form' => $form]],
 *
 * See documentation_internal/concepts/event-form.md, "The tabs below the cards".
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

?>
            <?php $this->showFieldset($values['form'], 'metadata');
