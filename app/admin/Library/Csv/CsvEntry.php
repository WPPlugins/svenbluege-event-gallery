<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Administrator\Library\Csv;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Downloadlog;

defined('ABSPATH') || exit;

/**
 * One line of the export of the download log (DownloadlogController::export()), in the order of the
 * headline. "Is Bot" was in the headline but not in the line, and the export passed it anyway, so
 * every column from the fourth on was shifted; it is a column of its own now (1 or 0).
 */
class CsvEntry {
    private $folder;
    private $file;
    private $type;
    private $isBot;
    private $created;
    private $joomlaUserId;
    private $joomlaUserEmail;
    private $orderId;
    private $orderEmail;

    public function __construct($folder, $file, $type, $isBot, $created, $joomlaUserId, $joomlaUserEmail, $orderId, $orderEmail)
    {
        $this->folder = $folder;
        $this->file = $file;
        $this->type = $type;
        $this->isBot = (int)$isBot === 1 ? 1 : 0;
        $this->created = $created;
        $this->joomlaUserId = $joomlaUserId;
        $this->joomlaUserEmail = $joomlaUserEmail;
        $this->orderId = $orderId;
        $this->orderEmail = $orderEmail;
    }

    /**
     * The line of a row of DownloadlogModel: the Joomla user and the order of a purchase come
     * with the row (juserid, juser_email, order_number, order_email).
     */
    public static function fromRow(object $row): self
    {
        $isPurchase = (string)$row->type === Downloadlog::TYPE_PURCHASE_FILE;

        return new self(
            (string)$row->folder,
            (string)$row->file,
            (string)$row->type,
            $row->isbot ?? 0,
            (string)($row->created ?? ''),
            is_numeric($row->juserid ?? null) ? (int)$row->juserid : '',
            (string)($row->juser_email ?? ''),
            $isPurchase ? (string)($row->order_number ?? '') : '',
            $isPurchase ? (string)($row->order_email ?? '') : ''
        );
    }

    public static function getCSVHeadline() {
        return [
            "Folder",
            "File",
            "Type",
            "Is Bot",
            "Created",
            "Joomla User Id",
            "Joomla User",
            "Order DocumentNo",
            "Order Email"
        ];
    }

    public function getCSVLine() {
        return [
            $this->folder,
            $this->file,
            $this->type,
            $this->isBot,
            $this->created,
            $this->joomlaUserId,
            $this->joomlaUserEmail,
            $this->orderId,
            $this->orderEmail
        ];
    }
}
