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
 * One tab of the options screen (options/default): the fields of one fieldset of config.xml,
 * printed by the platform. The content of a tab of showTabs().
 *
 *   'general' => ['label' => '...', 'snippet' => 'options/tab', 'values' => ['form' => $form, 'fieldset' => 'general']],
 *
 * See documentation_internal/architecture/wordpress-backend.md, "The options".
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

?>
            <?php $this->showFieldset($values['form'], (string)$values['fieldset']);
