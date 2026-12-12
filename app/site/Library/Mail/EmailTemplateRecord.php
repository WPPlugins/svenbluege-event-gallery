<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Mail;

use Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry;

defined('ABSPATH') || exit;

/**
 * The rules of the record of an email template: its table, what an id of it is, its attachments
 * and a copy, on every platform (architecture/platform-ports.md, "Records"). Joomla stores and
 * deletes it through the table class and the models of its backend, which ask attachments(),
 * attachmentsOf() and copy(); the WordPress plugin asks these rules in the generic save and delete
 * of its records adapter (table(), isId(), bind() in the place of the table) and in the save of
 * its form.
 *
 * See documentation_internal/concepts/mails.md, "The back end".
 */
final class EmailTemplateRecord
{
    /** The table of the own templates. */
    public const TABLE = '#__eventgallery_emailtemplate';

    /** The record of an email template, by the name the application stores it under => its table. */
    public const TABLES = ['Emailtemplate' => self::TABLE];

    /**
     * The table of the record of a name.
     *
     * @return string|null null for a name which is no email template
     */
    public static function table(string $name): ?string
    {
        return self::TABLES[$name] ?? null;
    }

    /**
     * Whether a text can be the id of an email template: a whole number of decimal digits, which
     * the database counts.
     */
    public static function isId(string $id): bool
    {
        return ctype_digit($id);
    }

    /**
     * The attachments a form posted as the record keeps them: a list of the file names, without
     * an empty value and without "-1", the "Do not use" option of a file list which older forms
     * had. A form without any attachment chosen posts none: that is no attachment.
     *
     * @return string[]
     */
    public static function attachments(mixed $posted): array
    {
        $files = \is_array($posted) ? array_filter($posted, 'is_scalar') : [];

        return array_values(array_filter(array_map('strval', $files), static fn (string $file): bool => $file !== '' && $file !== '-1'));
    }

    /**
     * The file of an attachment of an email template, by the name the template stores: a PDF
     * file below the media folder of the site, or null for a name the template may not send.
     * Both platforms answer PathsInterface::mailAttachment() with it, and the import of a mail
     * template asks it for every attachment (concepts/mails.md, "Where the text comes from").
     *
     * Null for a name without the extension pdf and for a name which could lead elsewhere: a
     * `..` segment, an absolute path, a colon (a drive, a stream wrapper), a control character.
     * A file which is there is taken only when its real path lies below the real path of the
     * media folder, so a link to elsewhere is refused. A file which is not there passes by its
     * name alone: the mail leaves it out, and an imported template keeps it for a file which
     * comes later.
     *
     * @param string $mediaFolder the media folder of the platform (PathsInterface::mediaFolder())
     *
     * @return string|null the full path, whether the file exists or not
     */
    public static function attachmentFile(string $mediaFolder, string $name): ?string
    {
        if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'pdf'
            || preg_match('/[\x00-\x1f\x7f:]/', $name) === 1
            || strpbrk($name[0], '/\\') !== false
            || \in_array('..', preg_split('#[/\\\\]#', $name), true)
        ) {
            return null;
        }
        $folder = rtrim($mediaFolder, '/\\');
        $path = $folder . '/' . $name;
        $real = realpath($path);
        if ($real === false) {
            return $path;
        }
        $base = realpath($folder);

        return $base !== false && str_starts_with($real, $base . DIRECTORY_SEPARATOR) ? $path : null;
    }

    /**
     * The fields as the row stores them: a list of attachments becomes the JSON of a registry
     * ({"0":"terms.pdf"}), as EmailtemplateTable::bind() of Joomla writes it.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public static function bind(array $data): array
    {
        if (isset($data['attachments']) && \is_array($data['attachments'])) {
            $data['attachments'] = (string) (new Registry())->loadArray($data['attachments']);
        }

        return $data;
    }

    /**
     * The stored attachments as the form lists them: the JSON of the row read back.
     *
     * @return array<int|string, mixed>
     */
    public static function attachmentsOf(mixed $stored): array
    {
        return (new Registry(\is_string($stored) ? $stored : null))->toArray();
    }

    /**
     * Save as Copy: the copy is unpublished. Two published templates of one mail and language
     * compete, and only the older one is sent.
     *
     * @param array<string, mixed> $data the fields of the copy
     *
     * @return array<string, mixed>
     */
    public static function copy(array $data): array
    {
        $data['published'] = 0;

        return $data;
    }
}
