<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Order\OrderNotice;

defined('ABSPATH') || exit;

/**
 * Shows a notice of the order service (Order\OrderService) on WordPress. WordPress has no message
 * queue: a notice for the admin is a warning of WP-CLI on the command line, and it is kept for the
 * request - the quick status change of the order list shows the notices of its save as messages
 * (taken(), Admin\OrderScreens::saveFromTheEditor()). Anywhere else it is dropped - the order
 * log has what went wrong, and a page of the checkout writes what it tells the buyer from the
 * answer it got, never from a notice (decision M9 of #2152).
 */
final class WordPressOrderNotices
{
    /** @var string[] the notices for the admin of this request, in their order */
    private static array $kept = [];

    public function __invoke(OrderNotice $notice): void
    {
        if ($notice->audience !== OrderNotice::ADMIN) {
            return;
        }
        self::$kept[] = $notice->message;
        if (\defined('WP_CLI') && \WP_CLI) {
            \WP_CLI::warning($notice->message);
        }
    }

    /**
     * The notices for the admin this request kept, taken out: who shows them shows them once.
     *
     * @return string[]
     */
    public static function taken(): array
    {
        $taken = self::$kept;
        self::$kept = [];

        return $taken;
    }
}
