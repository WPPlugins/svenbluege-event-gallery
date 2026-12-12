<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Backend;

defined('ABSPATH') || exit;

/**
 * What the upload knows about the limits of PHP and about the files Event Gallery takes: the
 * arithmetic of the sizes and the list of the endings, as shared code (UploadApi, the upload
 * screen). Whether PHP threw the body of a request away is a rule here too (bodyWasDropped()); the
 * shell reads the request and asks it (Helper\UploadHelper::requestTooLarge() on Joomla,
 * Rest\AdminRoutes in the WordPress plugin).
 */
final class UploadLimits
{
    /**
     * A size the way php.ini writes it - "8M", "1G", "512K", "1048576" - in bytes.
     * Anything it can not read is 0.
     */
    public static function parseSize(string $size): int
    {
        $size = trim($size);

        if (!preg_match('/^(\d+(?:\.\d+)?)\s*([kmgt]?)b?$/i', $size, $matches)) {
            return 0;
        }

        $power = ['' => 0, 'k' => 1, 'm' => 2, 'g' => 3, 't' => 4][strtolower($matches[2])];

        return (int) round((float) $matches[1] * (1024 ** $power));
    }

    /**
     * The largest file one request can carry, in bytes: the smaller one of upload_max_filesize
     * and post_max_size. **0 means no limit.**
     *
     * PHP reads a 0 in either setting as "unlimited", so a 0 on one side leaves the other side
     * as the limit. post_max_size is the limit of the whole request, not of the file, so a file
     * which is only a few hundred bytes below it still does not fit - the multipart framing, the
     * form token and the other fields travel in the same body.
     *
     * @param string|null $postMaxSize       defaults to the setting of PHP
     * @param string|null $uploadMaxFilesize defaults to the setting of PHP
     */
    public static function maxFileSize(?string $postMaxSize = null, ?string $uploadMaxFilesize = null): int
    {
        $limits = array_filter([
            self::parseSize($postMaxSize ?? (string) ini_get('post_max_size')),
            self::parseSize($uploadMaxFilesize ?? (string) ini_get('upload_max_filesize')),
        ]);

        return $limits === [] ? 0 : min($limits);
    }

    /**
     * @return string[] lower case, without the dot
     */
    public static function allowedExtensions(): array
    {
        return array_values(array_map('strtolower', COM_EVENTGALLERY_ALLOWED_FILE_EXTENSIONS));
    }

    /**
     * The value of the accept attribute of the file input: the extensions and the MIME types.
     * The MIME types are what makes a phone hand over a JPEG instead of a HEIC.
     */
    public static function acceptAttribute(): string
    {
        $extensions = array_map(static fn (string $extension) => '.' . $extension, self::allowedExtensions());

        return implode(',', array_merge($extensions, COM_EVENTGALLERY_ALLOWED_MIME_TYPES));
    }

    /**
     * A number of bytes for a person: "28 MB", "1.5 GB", "512 KB". 1024 based, because that is
     * how php.ini counts, and one decimal only where it says something.
     */
    public static function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $value = max(0, $bytes);
        $unit  = 0;

        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        $rounded = round($value, 1);

        return (floor($rounded) == $rounded ? (string) (int) $rounded : number_format($rounded, 1, '.', '')) . ' ' . $units[$unit];
    }

    /**
     * The limit as a sentence part for a message, or an empty string when there is none.
     */
    public static function maxFileSizeText(): string
    {
        $limit = self::maxFileSize();

        return $limit > 0 ? self::formatBytes($limit) : '';
    }

    /**
     * Whether PHP threw the body of a request away: a POST which says it has a body
     * (Content-Length above 0) and arrived with neither fields nor files. PHP does that with a
     * body larger than post_max_size; only the address and the headers are left. The token of
     * a form went with the body, so a shell asks this before the token: "invalid token" is no
     * answer to a file which was too large. An empty POST (no Content-Length, or 0) is no lost
     * body: its sender sent nothing.
     *
     * @param string $method        the method of the request, in any case
     * @param int    $contentLength the Content-Length the request says, 0 for none
     * @param bool   $hasFields     whether PHP read any field of the body
     * @param bool   $hasFiles      whether PHP read any file of the body
     */
    public static function bodyWasDropped(string $method, int $contentLength, bool $hasFields, bool $hasFiles): bool
    {
        return strtoupper($method) === 'POST' && $contentLength > 0 && !$hasFields && !$hasFiles;
    }
}
