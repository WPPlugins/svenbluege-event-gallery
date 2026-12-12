<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

defined('ABSPATH') || exit;

/**
 * A value the form takes without a control of its own (type formvalidationdummy): the source of
 * an event (FoldertypeField) posts the folder type, the accounts and the links of an event in one
 * control, and these fields let the form bind, filter and check them. The control is empty.
 */
final class FormValidationDummyField extends Field
{
    protected $type = 'formvalidationdummy';

    protected function control(): string
    {
        return '';
    }
}
