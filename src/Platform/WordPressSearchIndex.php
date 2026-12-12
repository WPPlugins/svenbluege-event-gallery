<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\SearchIndexInterface;

defined('ABSPATH') || exit;

/**
 * The search index on WordPress: there is nothing to index. The search of WordPress finds posts
 * and pages, not the events and the images of Event Gallery, and the plugin keeps no index of its
 * own - so a change is told to nobody, and nothing can fail. An error which code of the plugin
 * reports all the same is written to the general log and counted, as on Joomla.
 */
final class WordPressSearchIndex implements SearchIndexInterface
{
    /** How many errors were reported in this request. */
    private int $failures = 0;

    /** Nothing to index: the change needs no update, and none failed. */
    public function changeState(string $context, array $ids, int $value): bool
    {
        return true;
    }

    public function failed(string $context, array $ids, \Throwable $error): void
    {
        $this->failures++;

        Container::logger()->log(
            LoggerInterface::GENERAL,
            LoggerInterface::ERROR,
            'Search index not updated for ' . $context . ' ' . implode(',', $ids) . ': '
                . get_class($error) . ': ' . $error->getMessage()
        );
    }

    public function failures(): int
    {
        return $this->failures;
    }
}
