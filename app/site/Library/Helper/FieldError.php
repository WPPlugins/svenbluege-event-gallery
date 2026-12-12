<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

defined('ABSPATH') || exit;

/**
 * What is wrong with one field of a form, in words a buyer understands, and which field it is:
 * the page shows the message as a Joomla message and below the field itself (FormErrors).
 */
class FieldError extends \RuntimeException
{
    /**
     * @var string the name of the field in the form (billing_firstname, email, ...)
     */
    private $field;

    public function __construct(string $field, string $message)
    {
        parent::__construct($message);
        $this->field = $field;
    }

    public function getField(): string
    {
        return $this->field;
    }
}
