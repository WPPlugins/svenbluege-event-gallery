<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Exception;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

class UnsupportedFileExtensionException extends \InvalidArgumentException {

    /**
     * With a text of the language files as its message. Who throws names the key, as for a
     * TranslatedException: throw UnsupportedFileExtensionException::translated('COM_...').
     */
    public static function translated(string $key): self
    {
        return new self(Container::translator()->t($key));
    }

}
