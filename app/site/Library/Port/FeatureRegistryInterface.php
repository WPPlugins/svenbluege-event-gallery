<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * Which features of Event Gallery Extended this installation has.
 *
 * Shared code asks here instead of reading a constant of the edition. The platform answers from
 * what is packaged: on Joomla the installed package (Platform\Joomla\JoomlaFeatures), on
 * WordPress what the paid plugin registers. The names are a closed list, so a typing mistake
 * fails loudly instead of closing a gate silently. See concepts/editions.md, "The feature
 * registry".
 */
interface FeatureRegistryInterface
{
    /** the upload of images on the site */
    public const UPLOAD = 'upload';

    /** the albums of Flickr in full */
    public const FLICKR = 'flickr';

    /** the shared pages and the picker of Google Photos in full */
    public const GOOGLE_PHOTOS = 'googlephotos';

    /** the Design page and its tasks */
    public const DESIGN = 'design';

    /** the export and the import (page, tasks, console commands) */
    public const TRANSFER = 'transfer';

    public const NAMES = [self::UPLOAD, self::FLICKR, self::GOOGLE_PHOTOS, self::DESIGN, self::TRANSFER];

    /**
     * @param string $feature one of NAMES
     * @return bool whether this installation has the feature
     * @throws \InvalidArgumentException for a name which is not in NAMES
     */
    public function has(string $feature): bool;

    /**
     * @return bool whether Event Gallery Extended is installed: what the title of the backend,
     *              the offer of Extended and the notice of the Download ID follow
     */
    public function extended(): bool;
}
