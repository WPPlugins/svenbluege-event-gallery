<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * A secret of an account or a payment provider (type secret): the password of the engine which
 * never sends a stored secret to the browser. The input is always empty. When the form holds a
 * stored secret, the hint below the field says so (storedLine()), and the field is not required -
 * not for the label, not for the class which a script of the platform reads -, because a save
 * keeps the stored secret when the field stays empty and replaces it with a new value
 * (Database\StoredSecrets). The Joomla field of the component is Joomla's password with the same
 * rule (whenStored()) and keeps storedLine() for the fields which print their secret inputs
 * themselves (concepts/backend-design.md, "Forms").
 */
final class SecretField extends PasswordField
{
    protected $type = 'Secret';

    protected function setup(): void
    {
        $stored = self::whenStored($this->value, $this->class, $this->translatedDescription());
        if ($stored === null) {
            return;
        }
        $this->required = false;
        $this->class = $stored['class'];
        $this->description = $stored['description'];
        $this->translateDescription = false;
    }

    protected function shownValue(): string
    {
        return '';
    }

    /**
     * What a stored secret changes of the field: its classes without `required`, and its help with
     * the line which says that a secret is stored; null when no secret is stored.
     *
     * @param mixed  $value       the value of the field: the stored secret
     * @param string $class       the classes of the field
     * @param string $description the help of the field, translated
     *
     * @return array{class: string, description: string}|null
     */
    public static function whenStored($value, string $class, string $description): ?array
    {
        if (!is_scalar($value) || trim((string) $value) === '') {
            return null;
        }

        return [
            'class' => trim((string) preg_replace('/(^|\s)required(?=\s|$)/', ' ', $class)),
            'description' => trim($description . ' ' . self::storedLine()),
        ];
    }

    /**
     * "Stored. Leave the field empty to keep it." - also for the fields which render their secret
     * inputs themselves (the auth token of a Flickr account, the refresh token of a Google Photos
     * account).
     *
     * @param string $id the id of the line, for aria-describedby; none inside a hint
     */
    public static function storedLine(string $id = ''): string
    {
        return '<span class="d-block" data-eg-secret-stored' . ($id !== '' ? ' id="' . self::escape($id, ENT_QUOTES) . '"' : '') . '>'
            . Container::translator()->t('COM_EVENTGALLERY_SECRET_STORED') . '</span>';
    }
}
