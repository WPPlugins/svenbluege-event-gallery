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
 * The tokens a theme sets: what its sliders derive, then the tokens of its preset, then the
 * overrides of the site owner - the later wins. Only what differs from tokens.less is returned,
 * so a theme which changes nothing writes nothing (concepts/design-editor.md, "The sliders").
 */
final class Derivation
{
    /** The dark value of the accent of tokens.less, which a dark accent is lifted towards. */
    private const WHITE = '#ffffff';

    /** The ink which stands on a light accent, in the light and in the dark scheme. */
    private const INK_LIGHT = '#17191c';
    private const INK_DARK = '#131417';

    /** The hue of a cool and of a warm tone, and the saturation one step of the tone adds. */
    private const HUE_COOL = 215;
    private const HUE_WARM = 32;
    private const SATURATION_PER_STEP = 0.3;

    /** @return array<string, string|array{light: string, dark: string}> */
    public static function tokens(Theme $theme): array
    {
        $tokens = array_merge(
            self::fromSliders($theme->sliders),
            Presets::tokens($theme->preset),
            $theme->overrides
        );

        return array_filter(
            $tokens,
            static fn($value, string $name): bool => $value !== Tokens::defaultValue($name),
            ARRAY_FILTER_USE_BOTH
        );
    }

    /** @return array<string, string|array{light: string, dark: string}> */
    public static function fromSliders(array $sliders): array
    {
        $tokens = [];
        $s = array_merge(Sliders::DEFAULTS, $sliders);

        if ($s['accent'] !== Sliders::DEFAULTS['accent']) {
            $tokens += self::accent($s['accent']);
        }

        if ((int) $s['tone'] !== 0) {
            $tokens += self::tone((int) $s['tone']);
        }

        $round = Sliders::ROUND[$s['round']];
        if ($round !== 1.0) {
            foreach (['xs' => 4, 'sm' => 6, 'md' => 10, 'lg' => 14] as $step => $px) {
                $tokens['radius-' . $step] = (int) round($px * $round) . 'px';
            }
        }

        $density = Sliders::DENSITY[$s['density']];
        if ($density !== 1.0) {
            foreach (['2' => .5, '3' => .75, '4' => 1, '5' => 1.5] as $step => $rem) {
                $tokens['space-' . $step] = self::rem($rem * $density);
            }
            $tokens['control-height'] = Sliders::CONTROL_HEIGHT[$s['density']];
        }

        // the gap is var(--eg-space-2) in tokens.less: it is written when the slider moved, and
        // when the density changed the spaces, so the density never changes the gap
        if ($s['gap'] !== 'default' || $density !== 1.0) {
            $tokens['gap'] = Sliders::GAP[$s['gap']];
        }

        if ($s['shadow'] === 'none') {
            $tokens += ['shadow-sm' => 'none', 'shadow-md' => 'none', 'shadow-lg' => 'none'];
        } elseif ($s['shadow'] === 'strong') {
            $tokens += [
                'shadow-sm' => '0 2px 5px var(--eg-shadow-color-md)',
                'shadow-md' => '0 8px 24px var(--eg-shadow-color-md)',
                'shadow-lg' => '0 28px 70px var(--eg-shadow-color-lg)',
            ];
        }

        $font = Sliders::HEADING_FONT[$s['headingFont']];
        if ($font !== null) {
            $tokens['font-display'] = $font;
        }

        return $tokens;
    }

    /**
     * The accent and what stands on it. The dark scheme gets a lighter accent - near white for a
     * near-black accent, as tokens.less has it -, and the text on the accent is white or ink,
     * whichever reaches 4.5:1. A dark accent also draws the tick over a photo.
     */
    private static function accent(string $accent): array
    {
        $dark = Colour::luminance($accent) < .03 ? Colour::mix($accent, self::WHITE, .93) : Colour::mix($accent, self::WHITE, .42);

        return [
            'accent' => ['light' => $accent, 'dark' => $dark],
            'on-accent' => ['light' => self::onAccent($accent, self::INK_LIGHT), 'dark' => self::onAccent($dark, self::INK_DARK)],
            'selection-on-photo' => Colour::luminance($accent) < .2 ? $accent : self::INK_LIGHT,
        ];
    }

    /**
     * White or the ink of the scheme, whichever stands out more; for a middle accent, where
     * neither reaches 4.5:1, black.
     */
    private static function onAccent(string $accent, string $ink): string
    {
        $best = Colour::contrast(self::WHITE, $accent) >= Colour::contrast($ink, $accent) ? self::WHITE : $ink;

        return Colour::contrast($best, $accent) >= 4.5 ? $best : '#000000';
    }

    /**
     * The neutral colours with a hue: cool below 0, warm above. Each keeps the lightness it
     * needs for its contrast and takes a share of the saturation, the surfaces the most.
     */
    private static function tone(int $tone): array
    {
        $hue = $tone < 0 ? self::HUE_COOL : self::HUE_WARM;
        $saturation = abs($tone) * self::SATURATION_PER_STEP;
        $pair = static fn(float $sLight, float $lLight, float $sDark, float $lDark): array => [
            'light' => Colour::hsl($hue, $saturation * $sLight, $lLight),
            'dark' => Colour::hsl($hue, $saturation * $sDark, $lDark),
        ];

        return [
            'text' => $pair(.5, 10, .3, 93),
            'text-muted' => $pair(.6, 38, .4, 67),
            'surface' => $pair(1, 99, .5, 8),
            'surface-muted' => $pair(.9, 95, .5, 12),
            'surface-raised' => $pair(1, 99.5, .5, 11),
            'border' => $pair(.7, 89, .4, 19),
            'border-strong' => $pair(.6, 80, .4, 27),
        ];
    }

    private static function rem(float $value): string
    {
        $text = rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');

        return (str_starts_with($text, '0.') ? substr($text, 1) : $text) . 'rem';
    }
}
