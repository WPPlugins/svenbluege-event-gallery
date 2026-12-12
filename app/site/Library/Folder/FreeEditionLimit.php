<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Folder;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\FolderType;
use Svenbluege\Component\Eventgallery\Site\Library\Port\FeatureRegistryInterface;

defined('ABSPATH') || exit;

/**
 * The limit of the free version: of an album of Flickr or of a shared page of Google Photos it
 * shows the first 30 images, and the picker of Google Photos offers the first 30. The folders cut
 * their lists here, and the backend asks the same class how many of an event's images visitors see,
 * so the number it names is the one the folders use.
 *
 * Both folders keep every image of the album in the database and cut only what they hand out, so
 * the backend counts the whole album. The sources are named by the numbers the rows store
 * (FolderType), not by the classes of the folders: the event list asks for every row on every
 * platform, also on one which does not carry those classes (the WordPress plugin). Whether the
 * installation has the album whole is asked of the feature registry. See
 * documentation_internal/concepts/editions.md.
 */
final class FreeEditionLimit
{
    public const IMAGES = 30;

    /**
     * Whether this installation cuts the events of a folder type.
     */
    public static function cuts(int $folderTypeId): bool
    {
        $feature = match ($folderTypeId) {
            FolderType::FLICKR => FeatureRegistryInterface::FLICKR,
            FolderType::GOOGLE_PHOTOS => FeatureRegistryInterface::GOOGLE_PHOTOS,
            default => null,
        };
        $whole = $feature !== null && Container::features()->has($feature);

        return self::cutsFor($folderTypeId, $whole, defined('COM_EVENTGALLERY_I_USE_FLICKR_SINCE_A_LONG_TIME'));
    }

    /**
     * @param bool $extended whether the installation has the feature of the folder type
     *                       (Port\FeatureRegistryInterface), so shows its albums whole
     * @param bool $flickrExempt the constant of a config_override.php for sites which used Flickr
     *                           before the limit existed
     */
    public static function cutsFor(int $folderTypeId, bool $extended, bool $flickrExempt): bool
    {
        if ($extended) {
            return false;
        }

        if ($folderTypeId === FolderType::FLICKR) {
            return !$flickrExempt;
        }

        return $folderTypeId === FolderType::GOOGLE_PHOTOS;
    }

    /**
     * How many of an event's images visitors see when that is fewer than it has.
     *
     * @param int $images the published images of the event
     * @return int|null the number shown, null where nothing is cut
     */
    public static function shownOf(int $folderTypeId, int $images): ?int
    {
        return self::shown(self::cuts($folderTypeId), $images);
    }

    /**
     * @param bool $cut whether the event's folder type is cut, see cuts()
     * @return int|null the number shown, null where nothing is cut
     */
    public static function shown(bool $cut, int $images): ?int
    {
        return $cut && $images > self::IMAGES ? self::IMAGES : null;
    }
}
