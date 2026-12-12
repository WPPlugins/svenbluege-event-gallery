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
 * The breakpoints of a list (type breakpointeditor): from which width of the browser on how many
 * items stand in a row.
 *
 * The field posts one hidden input with the JSON CSSRenderer reads,
 * {"breakpoints":[{"width": 1, "itemsPerRow": 2}, ...]}, and prints the breakpoints as plain
 * lines; the script of the backend (media/backend/js/BreakpointEditor.js) replaces the lines with
 * the editor. The presets and the texts of the script are the attribute data-eg-breakpoint-data
 * of the wrapper, as JSON - an attribute, not a script element, which the escaping of a platform
 * keeps. The Joomla field of the component is a shell over markup().
 * See documentation_internal/concepts/frontend-lists.md, "The breakpoint editor".
 */
final class BreakpointEditorField extends Field
{
    protected $type = 'breakpointeditor';

    /**
     * The presets the editor offers, in this order; "automatic" is the list without breakpoints.
     *
     * @var array<string, array<int, array{width: int, itemsPerRow: int}>>
     */
    public const PRESETS = [
        'automatic' => [],
        'standard' => [
            ['width' => 1, 'itemsPerRow' => 2],
            ['width' => 768, 'itemsPerRow' => 3],
            ['width' => 1200, 'itemsPerRow' => 4],
        ],
        'four_steps' => [
            ['width' => 1, 'itemsPerRow' => 2],
            ['width' => 768, 'itemsPerRow' => 3],
            ['width' => 1200, 'itemsPerRow' => 4],
            ['width' => 1600, 'itemsPerRow' => 6],
        ],
        'large' => [
            ['width' => 1, 'itemsPerRow' => 1],
            ['width' => 768, 'itemsPerRow' => 2],
            ['width' => 1200, 'itemsPerRow' => 3],
        ],
        'dense' => [
            ['width' => 1, 'itemsPerRow' => 2],
            ['width' => 768, 'itemsPerRow' => 4],
            ['width' => 1200, 'itemsPerRow' => 6],
        ],
    ];

    /**
     * The keys of the texts of the script and the suffixes of their language keys.
     */
    private const TEXTS = [
        'presets' => 'PRESETS',
        'presetApplied' => 'PRESET_APPLIED',
        'preset_automatic' => 'PRESET_AUTOMATIC',
        'preset_standard' => 'PRESET_STANDARD',
        'preset_four_steps' => 'PRESET_FOUR_STEPS',
        'preset_large' => 'PRESET_LARGE',
        'preset_dense' => 'PRESET_DENSE',
        'empty' => 'EMPTY',
        'list' => 'LIST',
        'add' => 'ADD',
        'added' => 'ADDED',
        'remove' => 'REMOVE',
        'removed' => 'REMOVED',
        'from' => 'FROM',
        'columnsLabel' => 'COLUMNS',
        'columns' => 'N_COLUMNS',
        'columns_1' => 'N_COLUMNS_1',
        'fewer' => 'FEWER',
        'more' => 'MORE',
        'changed' => 'CHANGED',
        'invalidWidth' => 'INVALID_WIDTH',
        'duplicate' => 'DUPLICATE',
        'device_phone' => 'DEVICE_PHONE',
        'device_tablet' => 'DEVICE_TABLET',
        'device_desktop' => 'DEVICE_DESKTOP',
        'device_wide' => 'DEVICE_WIDE',
    ];

    private const KEY = 'COM_EVENTGALLERY_OPTIONS_BREAKPOINT_EDITOR_';

    protected function control(): string
    {
        return self::markup($this->name, $this->id, empty($this->value) ? $this->default : $this->value);
    }

    /**
     * @param mixed $value the stored value: the JSON of the field, or its decoded array
     */
    public static function markup(string $name, string $id, $value): string
    {
        $translator = Container::translator();
        $breakpoints = self::breakpoints($value);

        $texts = [];
        foreach (self::TEXTS as $text => $suffix) {
            $texts[$text] = $translator->t(self::KEY . $suffix);
        }
        $data = (string) json_encode(['presets' => self::PRESETS, 'texts' => $texts], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

        $lines = [];
        foreach ($breakpoints as $breakpoint) {
            $lines[] = '<li>' . self::escapeAll($translator->t(self::KEY . 'CHANGED', $breakpoint['width'],
                $translator->plural(self::KEY . 'N_COLUMNS', $breakpoint['itemsPerRow']))) . '</li>';
        }
        $plain = $lines === []
            ? '<p class="eg-form-hint" data-eg-breakpoint-plain>' . self::escapeAll($translator->t(self::KEY . 'EMPTY')) . '</p>'
            : '<ul class="eg-breakpoints__plain" data-eg-breakpoint-plain>' . implode('', $lines) . '</ul>';

        return '<div class="eg-breakpoints" data-eg-breakpoint-editor data-eg-breakpoint-data="' . self::escapeAll($data) . '">'
            . '<input type="hidden" name="' . self::escapeAll($name) . '"'
            . ' id="' . self::escapeAll($id) . '"'
            . ' value="' . self::escapeAll((string) json_encode(['breakpoints' => $breakpoints])) . '">'
            . $plain
            . '</div>';
    }

    /**
     * The breakpoints of a stored value, sorted by width; a value which does not read is none.
     * A width is at least 0, the items of a row at least 1.
     *
     * @param mixed $value the JSON of the field or its decoded array
     *
     * @return array<int, array{width: int, itemsPerRow: int}>
     */
    public static function breakpoints($value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        $breakpoints = [];
        foreach ((is_array($value) && is_array($value['breakpoints'] ?? null)) ? $value['breakpoints'] : [] as $item) {
            if (is_array($item) && isset($item['width'], $item['itemsPerRow'])) {
                $breakpoints[] = [
                    'width' => max(0, (int) $item['width']),
                    'itemsPerRow' => max(1, (int) $item['itemsPerRow']),
                ];
            }
        }

        usort($breakpoints, static fn (array $a, array $b): int => $a['width'] <=> $b['width']);

        return $breakpoints;
    }

    private static function escapeAll(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
