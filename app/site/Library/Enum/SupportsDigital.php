<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Enum;

defined('ABSPATH') || exit;

interface SupportsDigital {
    const SUPPORTS_DIGITAL_NO = 0;
    const SUPPORTS_DIGITAL_YES = 1;
    const SUPPORTS_DIGITAL_ONLY = 2;
}
