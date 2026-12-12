<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;

defined('ABSPATH') || exit;

/**
 * The log of the order logic: what went wrong after an order was written - a mail which could not
 * be sent, an automatic shipping which failed. It is the log `order` of the logger port
 * (Port\LoggerInterface): on Joomla the file `com_eventgallery_order.log.php` in the log folder,
 * category `com_eventgallery_order`.
 *
 * An entry never depends on some other class having been constructed in the same request first
 * (the logger used to be registered in the constructor of OrderTable, which a request that only
 * sends a mail never builds): the port writes without a setup.
 */
class OrderLog
{
    /** The name of the log. */
    const LOG = 'order';

    /**
     * @param string $message what happened; never the address or other personal data of the buyer
     * @param string $level one of the levels of LoggerInterface
     */
    public static function add(string $message, string $level = LoggerInterface::INFO): void
    {
        // never throws, see LoggerInterface
        Container::logger()->log(self::LOG, $level, $message);
    }

    /**
     * How an entry names an order: its id and, once it has one, its document number.
     *
     * @param LineitemContainer $order
     */
    public static function describe($order): string
    {
        $documentNumber = $order->getDocumentNumber();

        return 'order ' . $order->getId() . (empty($documentNumber) ? '' : ' (' . $documentNumber . ')');
    }
}
