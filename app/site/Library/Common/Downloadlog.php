<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Common;
defined('ABSPATH') || exit;
use Svenbluege\Component\Eventgallery\Site\Library\Access\DownloadDecision;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;

class Downloadlog
{
    // the words the access policy names a download by (Access\DownloadDecision), as the log stores them
    const TYPE_DOWNLOAD_FULL = DownloadDecision::LOG_DOWNLOAD_FULL;
    const TYPE_DOWNLOAD_ORIGINAL = DownloadDecision::LOG_DOWNLOAD_ORIGINAL;
    const TYPE_PURCHASE_FILE = DownloadDecision::LOG_PURCHASE_FILE;
    const TYPE_SHARE_EMAIL_FULL = DownloadDecision::LOG_SHARE_EMAIL_FULL;
    const TYPE_SHARE_EMAIL_ORIGINAL = DownloadDecision::LOG_SHARE_EMAIL_ORIGINAL;

    public static $TYPES = [
        self::TYPE_DOWNLOAD_FULL => "COM_EVENTGALLERY_DOWNLOADLOG_TYPES_DOWNLOAD_FULL",
        self::TYPE_DOWNLOAD_ORIGINAL => "COM_EVENTGALLERY_DOWNLOADLOG_TYPES_DOWNLOAD_ORIGINAL",
        self::TYPE_PURCHASE_FILE => "COM_EVENTGALLERY_DOWNLOADLOG_TYPES_PURCHASE",
        self::TYPE_SHARE_EMAIL_FULL => "COM_EVENTGALLERY_DOWNLOADLOG_TYPES_SHARE_EMAIL_FULL",
        self::TYPE_SHARE_EMAIL_ORIGINAL => "COM_EVENTGALLERY_DOWNLOADLOG_TYPES_SHARE_EMAIL_ORIGINAL",
    ];

    public static function getTypeDisplayName($type) {
        if (!isset(self::$TYPES[$type])) {
            return $type;
        }
        return Container::translator()->t(self::$TYPES[$type]);
    }

    /**
     * Writes one row of the download log while the option "Use Download Log" is on: who got
     * which file and how (concepts/download-log.md). The one place which writes the log;
     * until 7.0.0 the download controller and the share mail each built the row. The row is a
     * record of the platform (Port\RecordsInterface, the rules of Database\EntryRecord), the
     * user agent and the robot are what the request of the platform says
     * (Port\ApplicationInterface).
     *
     * @param File $file
     * @param string $type one of the TYPE_* constants, as the access policy named it
     * @param int|null $userId the user of the site, null for a guest
     * @param string $reference the id of the order for a purchase
     * @param Main|null $config the configuration which says whether the log is on; the options
     *                          of the component when left out
     */
    public static function record(File $file, string $type, ?int $userId, string $reference = '', ?Main $config = null): void
    {
        if (!($config ?? Main::getInstance())->getGeneral()->isDownloadLogEnabled()) {
            return;
        }

        $request = Container::application();

        Container::records()->save('Downloadlog', [
            'folder' => $file->getFolderName(),
            'file' => $file->getFileName(),
            'type' => $type,
            'reference' => $reference,
            'userid' => $userId,
            'isbot' => $request->isBot() ? 1 : 0,
            'browser' => $request->userAgent(),
        ]);
    }
}
