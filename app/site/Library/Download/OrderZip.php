<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Download;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;
use Svenbluege\Component\Eventgallery\Site\Library\Order;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use ZipArchive;

defined('ABSPATH') || exit;

/**
 * The ZIP of the files of an order: every image line item rendered as the buyer bought it
 * (PurchasedFile), under a name the caller gives. The download of a paid order on the site
 * takes the digital formats, the order page of the backend every format. Until 7.0.0 the site
 * fetched its own download addresses over HTTP for the ZIP and the backend built a second ZIP
 * of the originals without the formats.
 *
 * Everything happens in the one request, also on shared hosting: every line item gets the time
 * limit of the site anew where the platform can give it, the files are stored without compression - JPEG, PNG, GIF, WebP and
 * MP4 are compressed already, so deflating them costs about ten times the time for a ZIP 0.3 %
 * smaller -, and a request which ends early (the time limit of a very large order) still removes
 * the copies and the ZIP when PHP shuts down.
 */
final class OrderZip
{
    /** the log of the downloads of orders, com_eventgallery_orderdownload.log.php on Joomla */
    public const LOG = 'orderdownload';

    /**
     * @param Order $order
     * @param bool $digitalOnly only the line items of digital formats
     * @param callable $entryName fn(ImageLineitem $lineitem): string, the name in the ZIP without
     *                            an extension when the file name has none - it gets the one of
     *                            the mime type
     * @return string the path of the ZIP, a temporary file of the request: the caller removes it,
     *                at the latest it goes when PHP shuts down
     * @throws \RuntimeException when the ZIP cannot be written
     */
    public static function build(Order $order, bool $digitalOnly, callable $entryName): string
    {
        $path = tempnam(Container::paths()->temporary(), 'eg');
        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('The ZIP of the order could not be written.');
        }

        /** @var LocalCopy[] $copies kept until the ZIP is closed: addFile() reads them then */
        $copies = [];
        // a destructor would not run after the fatal error of a time limit; a shutdown function does
        register_shutdown_function(static function () use (&$copies, $path): void {
            foreach ($copies as $copy) {
                $copy->release();
            }
            if (is_file($path)) {
                Container::disk()->delete($path);
            }
        });

        foreach ($order->getLineItems() as $lineitem) {
            if (!$lineitem instanceof ImageLineitem || $lineitem->getFile() === null) {
                continue;
            }
            if ($digitalOnly && ($lineitem->getImageType() === null || !$lineitem->getImageType()->isDigital())) {
                continue;
            }

            Container::application()->renewTimeLimit();
            try {
                $original = FileSource::for($lineitem->getFile())->fetchOriginal();
                $copies[] = $original;
                $rendered = PurchasedFile::render($original, $lineitem);
                $copies[] = $rendered;
                $name = FileResponse::nameWithExtension($entryName($lineitem), $rendered->path);
                $zip->addFile($rendered->path, $name);
                $zip->setCompressionName($name, ZipArchive::CM_STORE);
            } catch (\Throwable $e) {
                Container::logger()->log(self::LOG, LoggerInterface::ERROR, 'OrderZip: the file ' . $lineitem->getFolderName() . '/' . $lineitem->getFileName() . ' of the order ' . $order->getId() . ' could not be added: ' . $e->getMessage());
            }
        }

        // close() writes the files into the ZIP
        Container::application()->renewTimeLimit();
        $zip->close();

        foreach ($copies as $copy) {
            $copy->release();
        }

        return $path;
    }

    /**
     * The names in the ZIP of the order page of the backend, which holds every format:
     * number_quantity_x_format_event_file, so that the photo lab sees what to print.
     *
     * @return callable fn(ImageLineitem $lineitem): string, for build()
     */
    public static function entryNameOfTheBackend(Order $order): callable
    {
        return static function (ImageLineitem $lineitem) use ($order): string {
            return implode('_', [
                $order->getDocumentNumber(),
                $lineitem->getQuantity(),
                'x',
                $lineitem->getImageType() === null ? 'format' : $lineitem->getImageType()->getName(),
                $lineitem->getFile()->getFolderName(),
                $lineitem->getFile()->getFileName(),
            ]);
        };
    }
}
