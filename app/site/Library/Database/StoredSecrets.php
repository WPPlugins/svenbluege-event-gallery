<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Database;

defined('ABSPATH') || exit;

/**
 * The secrets of an account or a payment provider - API secrets, keys, tokens - stay on the
 * server: the form never sends a stored one to the browser, so a secret field which comes back
 * empty means "keep the stored secret", and a new value replaces it. The models of the Joomla
 * backend ask it (Model\StoredSecretsTrait), which reads the stored secrets of the record.
 * concepts/backend-design.md, "Forms".
 */
final class StoredSecrets
{
    /**
     * The posted data with the stored secret in every secret field which came back empty or
     * blank; a field with a value keeps it.
     *
     * @param array<string, mixed>  $data   the posted form
     * @param array<string, string> $stored the stored secrets, by the name of their field
     *
     * @return array<string, mixed>
     */
    public static function keep(array $data, array $stored): array
    {
        foreach ($stored as $field => $secret) {
            if (trim((string) ($data[$field] ?? '')) === '') {
                $data[$field] = (string) $secret;
            }
        }

        return $data;
    }
}
