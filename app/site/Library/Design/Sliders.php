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
 * The sliders of the design editor and the values each one takes. A slider stands for a few
 * tokens at once; Derivation turns the values into tokens (concepts/design-editor.md, "The
 * sliders"). The values are names, not numbers, so a stored theme keeps its meaning when a
 * step is retuned. No slider changes the size of the images.
 */
final class Sliders
{
    /** The values of a theme which changes nothing: the look of tokens.less. */
    public const DEFAULTS = [
        'accent' => '#17191c',
        'tone' => 0,
        'round' => 'default',
        'density' => 'default',
        'shadow' => 'default',
        'gap' => 'default',
        'headingFont' => 'template',
    ];

    /** The neutral tone runs from -TONE_LIMIT (cool) to +TONE_LIMIT (warm). */
    public const TONE_LIMIT = 50;

    /** The factor of the radii per step of "round". */
    public const ROUND = ['square' => 0.0, 'subtle' => 0.6, 'default' => 1.0, 'soft' => 1.7];

    /** The factor of the spaces per step of "density", and the height of a control. */
    public const DENSITY = ['compact' => 0.75, 'default' => 1.0, 'airy' => 1.35];
    public const CONTROL_HEIGHT = ['compact' => '2.25rem', 'default' => '2.75rem', 'airy' => '3rem'];

    public const SHADOW = ['none', 'default', 'strong'];

    /** The gap between the images per step of "gap". */
    public const GAP = ['none' => '0px', '2px' => '2px', '4px' => '.25rem', 'default' => '.5rem', '12px' => '.75rem', '16px' => '1rem'];

    /**
     * The font of the headings per step of "headingFont"; null keeps the font of the template.
     * Only Apple systems know ui-rounded; Windows finds the rounded Arial of Office, a site which
     * loads one of the rounded web fonts gets it, everything else shows the sans.
     */
    public const HEADING_FONT = [
        'template' => null,
        'sans' => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
        'serif' => 'Georgia, "Times New Roman", serif',
        'rounded' => 'ui-rounded, "SF Pro Rounded", "Arial Rounded MT Bold", Nunito, Quicksand, "Varela Round", system-ui, sans-serif',
    ];

    /**
     * The steps a slider of names takes, keyed by the slider.
     *
     * @return array<string, string[]>
     */
    public static function steps(): array
    {
        return [
            'round' => array_keys(self::ROUND),
            'density' => array_keys(self::DENSITY),
            'shadow' => self::SHADOW,
            'gap' => array_keys(self::GAP),
            'headingFont' => array_keys(self::HEADING_FONT),
        ];
    }
}
