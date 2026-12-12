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
 * The content of the card "Where the images come from" of the event form: the source, a control of
 * the platform (Form\FoldertypeField - the segments with their legend, the fields of each source),
 * printed where the call stands. Joomla's shell appends the dialog of the Flickr albums.
 *
 *   'before' => ['event/source', ['form' => $form]],
 *
 * See documentation_internal/concepts/event-form.md, "Main column".
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$this->showControl($values['form']->getField('folder'));
