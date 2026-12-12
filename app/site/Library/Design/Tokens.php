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
 * The tokens of media/frontend/less/tokens.less which the design editor offers, with the kind
 * of value each one takes and its value in tokens.less (concepts/design-editor.md).
 *
 * A colour of the kind PAIR has a light and a dark value, as its light-dark() in tokens.less;
 * a DERIVED colour is a color-mix() of other tokens there and takes one value of any colour
 * form. A token whose default is null is unset in tokens.less on purpose (the font of the
 * template). The test of the page Design holds this list to what a page of the site gets from
 * tokens.less (concepts/design-editor.md).
 */
final class Tokens
{
    public const PAIR = 'pair';
    public const COLOUR = 'colour';
    public const DERIVED = 'derived';
    public const LENGTH = 'length';
    public const NUMBER = 'number';
    public const DURATION = 'duration';
    public const SHADOW = 'shadow';
    public const FONT = 'font';

    /** name without --eg- => [group, kind, light (or the one value), dark] */
    public const LIST = [
        'accent' => ['accent', self::PAIR, '#17191c', '#f2f3f5'],
        'on-accent' => ['accent', self::PAIR, '#ffffff', '#131417'],
        'accent-hover' => ['accent', self::DERIVED, 'color-mix(in oklab, var(--eg-accent) 86%, var(--eg-surface))', null],
        'accent-soft' => ['accent', self::DERIVED, 'color-mix(in oklab, var(--eg-accent) 8%, var(--eg-surface))', null],
        'selection-on-photo' => ['accent', self::COLOUR, '#17191c', null],
        'text' => ['surfaces', self::PAIR, '#17191c', '#ececee'],
        'text-muted' => ['surfaces', self::PAIR, '#5b6067', '#a2a6ad'],
        'surface' => ['surfaces', self::PAIR, '#ffffff', '#131417'],
        'surface-muted' => ['surfaces', self::PAIR, '#f1f2f4', '#1d1f24'],
        'surface-raised' => ['surfaces', self::PAIR, '#ffffff', '#1b1d22'],
        'border' => ['surfaces', self::PAIR, '#e2e4e8', '#2b2e35'],
        'border-strong' => ['surfaces', self::PAIR, '#c9ccd1', '#3d414a'],
        'success' => ['states', self::PAIR, '#15703e', '#5ad48b'],
        'warning' => ['states', self::PAIR, '#8a5700', '#f2c14e'],
        'danger' => ['states', self::PAIR, '#b42318', '#ff8a80'],
        'success-soft' => ['states', self::DERIVED, 'color-mix(in oklab, var(--eg-success) 12%, var(--eg-surface))', null],
        'warning-soft' => ['states', self::DERIVED, 'color-mix(in oklab, var(--eg-warning) 12%, var(--eg-surface))', null],
        'danger-soft' => ['states', self::DERIVED, 'color-mix(in oklab, var(--eg-danger) 12%, var(--eg-surface))', null],
        'on-photo' => ['photos', self::COLOUR, '#ffffff', null],
        'scrim' => ['photos', self::COLOUR, 'rgb(0 0 0 / .62)', null],
        'font' => ['type', self::FONT, null, null],
        'font-display' => ['type', self::FONT, null, null],
        'text-sm' => ['type', self::LENGTH, '.875rem', null],
        'text-md' => ['type', self::LENGTH, '1rem', null],
        'text-display' => ['type', self::LENGTH, 'clamp(1.375rem, 1.15rem + 1vw, 1.75rem)', null],
        'weight-bold' => ['type', self::NUMBER, '600', null],
        'leading' => ['type', self::NUMBER, '1.5', null],
        'space-2' => ['spacing', self::LENGTH, '.5rem', null],
        'space-3' => ['spacing', self::LENGTH, '.75rem', null],
        'space-4' => ['spacing', self::LENGTH, '1rem', null],
        'space-5' => ['spacing', self::LENGTH, '1.5rem', null],
        'gap' => ['spacing', self::LENGTH, 'var(--eg-space-2)', null],
        'control-height' => ['spacing', self::LENGTH, '2.75rem', null],
        'radius-xs' => ['radii', self::LENGTH, '4px', null],
        'radius-sm' => ['radii', self::LENGTH, '6px', null],
        'radius-md' => ['radii', self::LENGTH, '10px', null],
        'radius-lg' => ['radii', self::LENGTH, '14px', null],
        'tile-radius' => ['radii', self::LENGTH, 'var(--eg-radius-sm)', null],
        'shadow-sm' => ['shadows', self::SHADOW, '0 1px 2px var(--eg-shadow-color-sm)', null],
        'shadow-md' => ['shadows', self::SHADOW, '0 4px 14px var(--eg-shadow-color-md)', null],
        'shadow-lg' => ['shadows', self::SHADOW, '0 20px 50px var(--eg-shadow-color-lg)', null],
        'duration' => ['motion', self::DURATION, '150ms', null],
        'duration-slow' => ['motion', self::DURATION, '300ms', null],
    ];

    public static function has(string $name): bool
    {
        return isset(self::LIST[$name]);
    }

    public static function kind(string $name): string
    {
        return self::LIST[$name][1];
    }

    public static function isColour(string $name): bool
    {
        return in_array(self::LIST[$name][1], [self::PAIR, self::COLOUR, self::DERIVED], true);
    }

    /**
     * The value of a token in tokens.less: a light and a dark value for a pair, else one
     * value, null where tokens.less leaves it unset.
     *
     * @return array{light: string, dark: string}|string|null
     */
    public static function defaultValue(string $name)
    {
        [, $kind, $light, $dark] = self::LIST[$name];

        return $kind === self::PAIR ? ['light' => $light, 'dark' => $dark] : $light;
    }
}
