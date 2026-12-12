<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Exception;

defined('ABSPATH') || exit;

/**
 * Another request still renders this thumbnail after the wait (Common\RenderGate::forThumbnail()).
 * The thumbnail routes answer 503 without a body and render nothing; the same address is the
 * image a moment later. The message is English, for the logs.
 */
class ThumbnailBusyException extends \RuntimeException
{
    public function __construct(string $thumbnail)
    {
        parent::__construct('Another request still renders the thumbnail ' . basename($thumbnail) . '.', 503);
    }
}
