<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Design;

defined('ABSPATH') || exit;

/**
 * A theme as data: what the site stores, what an export writes and an import reads - one shape
 * for all three, so a stored theme of an older release is carried over the same way as an
 * imported file (concepts/design-editor.md, "Export and import").
 *
 * Reading checks every part. A token of an older release which was renamed is carried over to
 * its new name, one which is gone is left out, each with a note; anything else unknown or a
 * value ValueCheck refuses is a problem, and one problem keeps the whole theme out.
 */
final class ThemeFile
{
    public const FORMAT = 'eventgallery-theme';
    public const SCHEMA = 1;

    /** Tokens of earlier releases => their name today (the names of 6.5.0, tokens.less). */
    public const RENAMED = [
        'primary' => 'accent',
        'primary-hover' => 'accent-hover',
        'primary-soft' => 'accent-soft',
        'on-primary' => 'on-accent',
        'border-hover' => 'border-strong',
        'radius' => 'radius-lg',
        'shadow' => 'shadow-lg',
    ];

    /** Tokens of earlier releases or of a hand-written theme which a theme no longer sets. */
    public const REMOVED = ['tile-ratio', 'tile-min', 'focus-ring', 'transition'];

    /** The data of a theme, as the site stores it and an export writes it. */
    public static function write(Theme $theme, string $version): array
    {
        return [
            'format' => self::FORMAT,
            'schema' => self::SCHEMA,
            'tokensOf' => $version,
            'preset' => $theme->preset,
            'sliders' => $theme->sliders,
            'overrides' => (object) $theme->overrides,
        ];
    }

    /** Reads stored or imported data, decoded from JSON. */
    public static function read($data, string $version): Reading
    {
        $reading = new Reading();

        if (!is_array($data) || ($data['format'] ?? null) !== self::FORMAT) {
            $reading->problem('COM_EVENTGALLERY_DESIGN_PROBLEM_FORMAT');

            return $reading;
        }

        if (($data['schema'] ?? null) !== self::SCHEMA) {
            $reading->problem('COM_EVENTGALLERY_DESIGN_PROBLEM_SCHEMA', (string) (int) ($data['schema'] ?? 0));

            return $reading;
        }

        $preset = $data['preset'] ?? Presets::DEFAULT;
        if (!is_string($preset) || !Presets::has($preset)) {
            $reading->problem('COM_EVENTGALLERY_DESIGN_PROBLEM_PRESET', self::text($preset));
            $preset = Presets::DEFAULT;
        }

        $sliders = self::sliders($data['sliders'] ?? [], $preset, $reading);
        $overrides = self::overrides($data['overrides'] ?? [], $reading);

        if (isset($data['tokensOf']) && is_string($data['tokensOf']) && $data['tokensOf'] !== $version && $reading->notes !== []) {
            array_unshift($reading->notes, ['key' => 'COM_EVENTGALLERY_DESIGN_NOTE_OLDER', 'args' => [self::text($data['tokensOf'])]]);
        }

        if ($reading->problems === []) {
            $reading->theme = new Theme($preset, $sliders, $overrides);
        }

        return $reading;
    }

    private static function sliders($given, string $preset, Reading $reading): array
    {
        $sliders = Presets::sliders($preset);
        if (!is_array($given)) {
            $reading->problem('COM_EVENTGALLERY_DESIGN_PROBLEM_SLIDER', 'sliders', '');

            return $sliders;
        }

        $steps = Sliders::steps();
        foreach ($given as $name => $value) {
            $name = (string) $name;
            if ($name === 'accent') {
                if (is_string($value) && Colour::isHex($value)) {
                    $sliders['accent'] = strtolower($value);
                    continue;
                }
            } elseif ($name === 'tone') {
                if (is_int($value) && abs($value) <= Sliders::TONE_LIMIT) {
                    $sliders['tone'] = $value;
                    continue;
                }
            } elseif (isset($steps[$name])) {
                if (is_string($value) && in_array($value, $steps[$name], true)) {
                    $sliders[$name] = $value;
                    continue;
                }
            }

            $reading->problem('COM_EVENTGALLERY_DESIGN_PROBLEM_SLIDER', $name, self::text($value));
        }

        return $sliders;
    }

    private static function overrides($given, Reading $reading): array
    {
        $overrides = [];
        if (!is_array($given)) {
            $reading->problem('COM_EVENTGALLERY_DESIGN_PROBLEM_TOKEN', 'overrides');

            return $overrides;
        }

        foreach ($given as $name => $value) {
            $name = (string) $name;
            if (in_array($name, self::REMOVED, true)) {
                $reading->note('COM_EVENTGALLERY_DESIGN_NOTE_REMOVED', '--eg-' . $name);
                continue;
            }
            if (isset(self::RENAMED[$name])) {
                $reading->note('COM_EVENTGALLERY_DESIGN_NOTE_RENAMED', '--eg-' . $name, '--eg-' . self::RENAMED[$name]);
                $name = self::RENAMED[$name];
            }
            if (!Tokens::has($name)) {
                $reading->problem('COM_EVENTGALLERY_DESIGN_PROBLEM_TOKEN', self::text('--eg-' . $name));
                continue;
            }

            $kind = Tokens::kind($name);
            if (is_array($value)) {
                $light = $value['light'] ?? null;
                $dark = $value['dark'] ?? null;
                if ($kind !== Tokens::PAIR || !is_string($light) || !is_string($dark) || count($value) !== 2) {
                    $reading->problem('COM_EVENTGALLERY_DESIGN_PROBLEM_SCHEMES', '--eg-' . $name);
                    continue;
                }
                $problem = ValueCheck::problem($kind, $light) ?? ValueCheck::problem($kind, $dark);
                $checked = ['light' => $light, 'dark' => $dark];
            } elseif (is_string($value)) {
                $problem = ValueCheck::problem($kind, $value);
                $checked = $kind === Tokens::PAIR ? ['light' => $value, 'dark' => $value] : $value;
            } else {
                $problem = 'COM_EVENTGALLERY_DESIGN_PROBLEM_SIZE';
                $checked = null;
            }

            if ($problem !== null) {
                $reading->problem($problem, '--eg-' . $name);
                continue;
            }
            $overrides[$name] = $checked;
        }

        return $overrides;
    }

    /** A value of the data as a short text for a message: data, never markup or a sentence of its own. */
    private static function text($value): string
    {
        $text = is_scalar($value) ? (string) $value : gettype($value);

        return mb_substr(preg_replace('/[^\P{C}]/u', '', $text) ?? '', 0, 60);
    }
}
